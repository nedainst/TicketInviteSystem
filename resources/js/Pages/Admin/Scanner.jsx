import { useEffect, useRef, useState } from 'react';
import { Head } from '@inertiajs/react';
import { Html5Qrcode } from 'html5-qrcode';
import {
    Camera,
    CameraSlash,
    CheckCircle,
    Keyboard,
    QrCode,
    Warning,
    XCircle,
} from '@phosphor-icons/react';
import { AdminLayout } from '../../layouts/AdminLayout';
import { Badge } from '../../components/ui/Badge';
import { Button } from '../../components/ui/Button';
import { Card, CardBody, CardHeader } from '../../components/ui/Card';
import { Input, Select } from '../../components/ui/Input';
import { formatDateTimeID } from '../../lib/utils';

export default function Scanner({ events = [], recentCheckins: initialCheckins = [] }) {
    const [selectedEventId, setSelectedEventId] = useState('');
    const [manualCode, setManualCode] = useState('');
    const [cameraActive, setCameraActive] = useState(false);
    const [cameraError, setCameraError] = useState('');
    const [busy, setBusy] = useState(false);
    const [result, setResult] = useState(null);
    const [recentCheckins, setRecentCheckins] = useState(initialCheckins);

    const scannerRef = useRef(null);
    const lastScannedRef = useRef({ code: '', at: 0 });
    const inputRef = useRef(null);

    const csrfToken = () =>
        document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const submitCode = async (rawCode) => {
        const code = String(rawCode || '').trim();
        if (!code || busy) return;

        // Prevent rapid duplicate scans from camera within 3 seconds
        const now = Date.now();
        if (lastScannedRef.current.code === code && now - lastScannedRef.current.at < 3000) {
            return;
        }
        lastScannedRef.current = { code, at: now };

        setBusy(true);
        try {
            const response = await fetch('/admin/scanner/validate', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken(),
                },
                body: JSON.stringify({
                    code,
                    event_id: selectedEventId ? Number(selectedEventId) : null,
                }),
            });

            const payload = await response.json();
            setResult(payload);

            if (payload.status === 'checked_in' && payload.attendance) {
                setRecentCheckins((prev) => [payload.attendance, ...prev].slice(0, 20));
            }
        } catch {
            setResult({
                status: 'error',
                message: 'Gagal menghubungi server validasi. Periksa koneksi Anda.',
            });
        } finally {
            setBusy(false);
            setManualCode('');
            inputRef.current?.focus();
        }
    };

    const startCamera = async () => {
        setCameraError('');
        try {
            const html5Qr = new Html5Qrcode('qr-reader-region');
            scannerRef.current = html5Qr;
            await html5Qr.start(
                { facingMode: 'environment' },
                { fps: 10, qrbox: { width: 240, height: 240 } },
                (decodedText) => {
                    submitCode(decodedText);
                },
                () => {}
            );
            setCameraActive(true);
        } catch {
            setCameraError(
                'Kamera tidak dapat diakses. Pastikan izin kamera aktif atau gunakan input manual / barcode scanner di samping.'
            );
            setCameraActive(false);
        }
    };

    const stopCamera = async () => {
        if (scannerRef.current) {
            try {
                await scannerRef.current.stop();
                await scannerRef.current.clear();
            } catch {
                // ignore cleanup errors
            }
            scannerRef.current = null;
        }
        setCameraActive(false);
    };

    useEffect(() => {
        return () => {
            if (scannerRef.current) {
                scannerRef.current.stop().catch(() => {});
            }
        };
    }, []);

    const handleManualSubmit = (e) => {
        e.preventDefault();
        submitCode(manualCode);
    };

    const renderResultBanner = () => {
        if (!result) return null;

        const configs = {
            checked_in: {
                wrap: 'border-[#CBE5D6] bg-[#EAF5EF] text-[#0F5132]',
                Icon: CheckCircle,
                heading: 'Check-In Berhasil',
            },
            already_checked_in: {
                wrap: 'border-[#FDE68A] bg-[#FEF3C7] text-[#92400E]',
                Icon: Warning,
                heading: 'Sudah Check-In Sebelumnya',
            },
            wrong_event: {
                wrap: 'border-[#FECACA] bg-[#FEF2F2] text-[#991B1B]',
                Icon: XCircle,
                heading: 'Acara Tidak Sesuai',
            },
            not_approved: {
                wrap: 'border-[#FECACA] bg-[#FEF2F2] text-[#991B1B]',
                Icon: XCircle,
                heading: 'Belum Disetujui',
            },
            not_found: {
                wrap: 'border-[#FECACA] bg-[#FEF2F2] text-[#991B1B]',
                Icon: XCircle,
                heading: 'Tiket Tidak Ditemukan',
            },
            error: {
                wrap: 'border-[#FECACA] bg-[#FEF2F2] text-[#991B1B]',
                Icon: XCircle,
                heading: 'Kesalahan Validasi',
            },
        };

        const cfg = configs[result.status] || configs.error;
        const Icon = cfg.Icon;

        return (
            <div className={`rounded-xl border p-5 ${cfg.wrap}`} role="alert">
                <div className="flex items-start gap-3">
                    <Icon size={24} weight="fill" className="mt-0.5 shrink-0" />
                    <div className="min-w-0 flex-1">
                        <h3 className="text-base font-bold">{cfg.heading}</h3>
                        <p className="mt-0.5 text-sm">{result.message}</p>

                        {result.guest && (
                            <dl className="mt-3 grid grid-cols-1 gap-2 border-t border-current/15 pt-3 text-xs sm:grid-cols-2">
                                <div>
                                    <dt className="opacity-75">Nama Tamu</dt>
                                    <dd className="font-semibold text-sm">{result.guest.name}</dd>
                                </div>
                                <div>
                                    <dt className="opacity-75">Kode Tiket</dt>
                                    <dd className="font-mono font-semibold">{result.guest.code}</dd>
                                </div>
                                {result.guest.event_name && (
                                    <div>
                                        <dt className="opacity-75">Acara</dt>
                                        <dd className="font-medium">{result.guest.event_name}</dd>
                                    </div>
                                )}
                                {result.guest.scan_time && (
                                    <div>
                                        <dt className="opacity-75">Waktu Scan</dt>
                                        <dd className="font-medium">{formatDateTimeID(result.guest.scan_time)}</dd>
                                    </div>
                                )}
                            </dl>
                        )}
                    </div>
                </div>
            </div>
        );
    };

    return (
        <AdminLayout
            title="Scanner QR Check-In"
            subtitle="Pindai QR melalui kamera perangkat atau ketik kode tiket secara manual."
        >
            <Head title="Scanner QR Check-In" />

            <div className="grid grid-cols-1 gap-6 lg:grid-cols-12">
                {/* Left: Scanner Controls */}
                <div className="lg:col-span-7 space-y-5">
                    <Card>
                        <CardHeader className="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h2 className="text-sm font-semibold text-[#141413]">Filter Acara Aktif (Opsional)</h2>
                                <p className="text-xs text-[#5C5A55]">
                                    Kunci validasi hanya untuk satu acara tertentu agar tiket acara lain ditolak.
                                </p>
                            </div>
                            <Select
                                value={selectedEventId}
                                onChange={(e) => setSelectedEventId(e.target.value)}
                                className="w-full sm:w-64"
                                aria-label="Pilih acara untuk validasi"
                            >
                                <option value="">Semua Acara</option>
                                {events.map((ev) => (
                                    <option key={ev.id} value={ev.id}>
                                        {ev.event_name}
                                    </option>
                                ))}
                            </Select>
                        </CardHeader>
                        <CardBody className="space-y-5">
                            {/* Manual / Handheld Scanner Input */}
                            <form onSubmit={handleManualSubmit} className="space-y-2">
                                <label htmlFor="manual-qr-input" className="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wider text-[#5C5A55]">
                                    <Keyboard size={15} />
                                    Input Manual atau Barcode Scanner USB
                                </label>
                                <div className="flex flex-col gap-2 sm:flex-row">
                                    <Input
                                        ref={inputRef}
                                        id="manual-qr-input"
                                        value={manualCode}
                                        onChange={(e) => setManualCode(e.target.value)}
                                        placeholder="Tempel atau ketik kode (contoh: REG-02-BAGAS9)"
                                        className="font-mono"
                                        autoFocus
                                    />
                                    <Button type="submit" disabled={busy || !manualCode.trim()} className="shrink-0">
                                        <QrCode size={17} weight="duotone" />
                                        {busy ? 'Memeriksa...' : 'Validasi'}
                                    </Button>
                                </div>
                            </form>

                            {renderResultBanner()}

                            {/* Camera QR Region */}
                            <div className="rounded-xl border border-[#E6E3DC] bg-[#FAF9F7] p-4">
                                <div className="flex flex-wrap items-center justify-between gap-3">
                                    <div>
                                        <p className="text-sm font-semibold text-[#141413]">Pemindai Kamera</p>
                                        <p className="text-xs text-[#5C5A55]">
                                            Arahkan kamera ke kode QR pada tiket digital tamu.
                                        </p>
                                    </div>
                                    {cameraActive ? (
                                        <Button variant="dangerOutline" size="sm" onClick={stopCamera}>
                                            <CameraSlash size={16} />
                                            Matikan Kamera
                                        </Button>
                                    ) : (
                                        <Button variant="outline" size="sm" onClick={startCamera}>
                                            <Camera size={16} />
                                            Aktifkan Kamera
                                        </Button>
                                    )}
                                </div>

                                {cameraError && (
                                    <p className="mt-3 rounded-lg border border-[#FECACA] bg-[#FEF2F2] px-3 py-2 text-xs text-[#991B1B]">
                                        {cameraError}
                                    </p>
                                )}

                                <div
                                    id="qr-reader-region"
                                    className={`mt-4 overflow-hidden rounded-lg bg-[#141413] ${
                                        cameraActive ? 'min-h-[280px]' : 'hidden'
                                    }`}
                                />
                            </div>
                        </CardBody>
                    </Card>
                </div>

                {/* Right: Live Check-in Log */}
                <div className="lg:col-span-5">
                    <Card>
                        <CardHeader>
                            <h2 className="text-sm font-semibold text-[#141413]">Riwayat Check-In Terbaru</h2>
                            <p className="text-xs text-[#5C5A55]">Diperbarui otomatis setiap pemindaian berhasil</p>
                        </CardHeader>
                        <div className="divide-y divide-[#EFECE6] max-h-[600px] overflow-y-auto">
                            {recentCheckins.length === 0 ? (
                                <p className="px-6 py-10 text-center text-sm text-[#5C5A55]">
                                    Belum ada tamu yang dipindai.
                                </p>
                            ) : (
                                recentCheckins.map((item) => (
                                    <div key={item.id} className="flex items-start justify-between gap-3 px-5 py-3.5">
                                        <div className="min-w-0">
                                            <p className="truncate text-sm font-semibold text-[#141413]">{item.guest_name}</p>
                                            <p className="truncate text-xs text-[#5C5A55]">{item.event?.event_name}</p>
                                            <p className="mt-0.5 font-mono text-[11px] text-[#78756E]">{item.scanned_code}</p>
                                        </div>
                                        <div className="shrink-0 text-right">
                                            <Badge tone={item.source === 'invitation' ? 'emerald' : 'slate'}>
                                                {item.source === 'invitation' ? 'Undangan' : 'Registrasi'}
                                            </Badge>
                                            <p className="mt-1 text-[11px] text-[#5C5A55]">
                                                {formatDateTimeID(item.scan_time)}
                                            </p>
                                        </div>
                                    </div>
                                ))
                            )}
                        </div>
                    </Card>
                </div>
            </div>
        </AdminLayout>
    );
}
