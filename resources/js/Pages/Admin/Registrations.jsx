import { useState } from 'react';
import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    Check,
    ClipboardText,
    MagnifyingGlass,
    PaperPlaneTilt,
    QrCode,
    Trash,
    X,
} from '@phosphor-icons/react';
import { AdminLayout } from '../../layouts/AdminLayout';
import { Badge } from '../../components/ui/Badge';
import { Button } from '../../components/ui/Button';
import { Card } from '../../components/ui/Card';
import { EmptyState } from '../../components/ui/EmptyState';
import { Field, Input, Select, Textarea } from '../../components/ui/Input';
import { Modal } from '../../components/ui/Modal';
import { formatDateTimeID } from '../../lib/utils';

export default function Registrations({ registrations, counts, events = [], filters }) {
    const [search, setSearch] = useState(filters?.search || '');
    const [eventId, setEventId] = useState(filters?.event_id || 'all');
    const [status, setStatus] = useState(filters?.status || 'all');
    const [rejectTarget, setRejectTarget] = useState(null);

    const rejectForm = useForm({ rejection_reason: '' });

    const applyFilter = (nextSearch, nextEvent, nextStatus) => {
        router.get(
            '/admin/registrations',
            { search: nextSearch, event_id: nextEvent, status: nextStatus },
            { preserveState: true, replace: true }
        );
    };

    const handleApprove = (reg) => {
        router.post(`/admin/registrations/${reg.id}/approve`, {}, { preserveScroll: true });
    };

    const handleResendEmail = (reg) => {
        router.post(`/admin/registrations/${reg.id}/resend-email`, {}, { preserveScroll: true });
    };

    const handleRejectSubmit = (e) => {
        e.preventDefault();
        if (!rejectTarget) return;
        rejectForm.post(`/admin/registrations/${rejectTarget.id}/reject`, {
            preserveScroll: true,
            onSuccess: () => {
                setRejectTarget(null);
                rejectForm.reset();
            },
        });
    };

    const handleDelete = (reg) => {
        if (!window.confirm(`Hapus data pendaftaran atas nama ${reg.name}?`)) return;
        router.delete(`/admin/registrations/${reg.id}`, { preserveScroll: true });
    };

    const tabs = [
        { key: 'all', label: 'Semua', count: counts?.all ?? 0 },
        { key: 'pending', label: 'Menunggu', count: counts?.pending ?? 0 },
        { key: 'approved', label: 'Disetujui', count: counts?.approved ?? 0 },
        { key: 'rejected', label: 'Ditolak', count: counts?.rejected ?? 0 },
    ];

    const rows = registrations?.data || [];

    return (
        <AdminLayout
            title="Pendaftaran Online"
            subtitle="Verifikasi pendaftar dari portal publik dan terbitkan tiket QR otomatis."
        >
            <Head title="Pendaftaran Online" />

            {/* Status Tabs */}
            <div className="mb-5 flex flex-wrap items-center gap-2 border-b border-[#E6E3DC] pb-3">
                {tabs.map((tab) => {
                    const active = status === tab.key;
                    return (
                        <button
                            key={tab.key}
                            type="button"
                            onClick={() => {
                                setStatus(tab.key);
                                applyFilter(search, eventId, tab.key);
                            }}
                            className={`inline-flex min-h-[38px] items-center gap-2 rounded-lg px-3.5 py-1.5 text-xs font-semibold transition-colors ${
                                active
                                    ? 'bg-[#0F5132] text-white'
                                    : 'bg-white border border-[#E6E3DC] text-[#45433E] hover:bg-[#F1EFEA]'
                            }`}
                        >
                            <span>{tab.label}</span>
                            <span
                                className={`rounded px-1.5 py-0.5 font-mono text-[11px] ${
                                    active ? 'bg-white/20 text-white' : 'bg-[#F1EFEA] text-[#5C5A55]'
                                }`}
                            >
                                {tab.count}
                            </span>
                        </button>
                    );
                })}
            </div>

            {/* Search + Event Filter */}
            <div className="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        applyFilter(search, eventId, status);
                    }}
                    className="flex flex-1 max-w-md gap-2"
                >
                    <div className="relative flex-1">
                        <MagnifyingGlass size={17} className="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-[#78756E]" />
                        <Input
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Cari nama, email, instansi, atau kode QR..."
                            className="pl-10"
                        />
                    </div>
                    <Button type="submit" variant="secondary">
                        Cari
                    </Button>
                </form>

                <Select
                    value={eventId}
                    onChange={(e) => {
                        setEventId(e.target.value);
                        applyFilter(search, e.target.value, status);
                    }}
                    className="w-60"
                    aria-label="Filter acara"
                >
                    <option value="all">Semua Acara</option>
                    {events.map((ev) => (
                        <option key={ev.id} value={ev.id}>
                            {ev.event_name}
                        </option>
                    ))}
                </Select>
            </div>

            {rows.length === 0 ? (
                <EmptyState
                    icon={ClipboardText}
                    title="Tidak ada data pendaftaran"
                    description="Pendaftar yang mengisi formulir pada halaman publik acara akan muncul di sini."
                />
            ) : (
                <Card className="overflow-hidden">
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-[#EFECE6] bg-[#FAF9F7] text-xs font-semibold uppercase tracking-wider text-[#5C5A55]">
                                <tr>
                                    <th className="px-5 py-3.5">Peserta</th>
                                    <th className="px-5 py-3.5">Acara</th>
                                    <th className="px-5 py-3.5">Status & Kode</th>
                                    <th className="px-5 py-3.5">Waktu Daftar</th>
                                    <th className="px-5 py-3.5 text-right">Tindakan</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[#EFECE6]">
                                {rows.map((reg) => (
                                    <tr key={reg.id} className="hover:bg-[#FAF9F7]/70">
                                        <td className="px-5 py-3.5">
                                            <p className="font-semibold text-[#141413]">{reg.name}</p>
                                            <p className="text-xs text-[#5C5A55]">{reg.email}</p>
                                            {reg.organization && (
                                                <p className="text-xs text-[#78756E]">{reg.organization}</p>
                                            )}
                                        </td>
                                        <td className="px-5 py-3.5">
                                            <p className="max-w-xs truncate font-medium text-[#141413]">{reg.event?.event_name}</p>
                                            {reg.notes && <p className="mt-0.5 max-w-xs truncate text-xs text-[#5C5A55]">Catatan: {reg.notes}</p>}
                                        </td>
                                        <td className="px-5 py-3.5">
                                            <div className="space-y-1">
                                                <Badge
                                                    tone={
                                                        reg.status === 'approved'
                                                            ? 'emerald'
                                                            : reg.status === 'rejected'
                                                            ? 'crimson'
                                                            : 'amber'
                                                    }
                                                >
                                                    {reg.status === 'approved'
                                                        ? 'Disetujui'
                                                        : reg.status === 'rejected'
                                                        ? 'Ditolak'
                                                        : 'Menunggu'}
                                                </Badge>
                                                {reg.qr_code && (
                                                    <p className="font-mono text-xs font-semibold text-[#141413]">{reg.qr_code}</p>
                                                )}
                                                {reg.status === 'rejected' && reg.rejection_reason && (
                                                    <p className="max-w-xs text-xs text-[#991B1B]">{reg.rejection_reason}</p>
                                                )}
                                            </div>
                                        </td>
                                        <td className="px-5 py-3.5 text-xs text-[#5C5A55]">
                                            {formatDateTimeID(reg.registered_at)}
                                        </td>
                                        <td className="px-5 py-3.5">
                                            <div className="flex items-center justify-end gap-1.5">
                                                {reg.status === 'pending' && (
                                                    <>
                                                        <Button size="sm" onClick={() => handleApprove(reg)}>
                                                            <Check size={15} weight="bold" />
                                                            Setujui
                                                        </Button>
                                                        <Button
                                                            variant="dangerOutline"
                                                            size="sm"
                                                            onClick={() => setRejectTarget(reg)}
                                                        >
                                                            <X size={15} weight="bold" />
                                                            Tolak
                                                        </Button>
                                                    </>
                                                )}
                                                {reg.status === 'approved' && reg.qr_code && (
                                                    <>
                                                        <Button
                                                            variant="outline"
                                                            size="sm"
                                                            onClick={() => handleResendEmail(reg)}
                                                            title={`Kirim ulang tiket ke ${reg.email}`}
                                                        >
                                                            <PaperPlaneTilt size={15} weight="duotone" />
                                                            {reg.invitation_sent ? 'Kirim Ulang' : 'Kirim Email'}
                                                        </Button>
                                                        <Link
                                                            href={`/ticket/${reg.qr_code}`}
                                                            target="_blank"
                                                            className="inline-flex h-9 items-center gap-1 rounded-lg border border-[#D8D4CA] bg-white px-2.5 text-xs font-medium text-[#141413] hover:bg-[#F1EFEA]"
                                                        >
                                                            <QrCode size={15} />
                                                            Tiket
                                                        </Link>
                                                    </>
                                                )}
                                                <Button variant="ghost" size="sm" onClick={() => handleDelete(reg)} title="Hapus">
                                                    <Trash size={15} />
                                                </Button>
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </Card>
            )}

            <Modal
                open={Boolean(rejectTarget)}
                onClose={() => setRejectTarget(null)}
                title="Tolak Pendaftaran"
                subtitle={rejectTarget ? `Pendaftar: ${rejectTarget.name} (${rejectTarget.email})` : ''}
                size="sm"
            >
                <form onSubmit={handleRejectSubmit} className="space-y-4">
                    <Field label="Alasan Penolakan" htmlFor="rej-reason">
                        <Textarea
                            id="rej-reason"
                            rows={3}
                            value={rejectForm.data.rejection_reason}
                            onChange={(e) => rejectForm.setData('rejection_reason', e.target.value)}
                            placeholder="Tuliskan alasan singkat yang akan dilihat pendaftar saat mengecek status."
                        />
                    </Field>
                    <div className="flex justify-end gap-2 border-t border-[#EFECE6] pt-4">
                        <Button variant="outline" onClick={() => setRejectTarget(null)}>
                            Batal
                        </Button>
                        <Button type="submit" variant="danger" disabled={rejectForm.processing}>
                            Konfirmasi Penolakan
                        </Button>
                    </div>
                </form>
            </Modal>
        </AdminLayout>
    );
}
