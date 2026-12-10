import { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import { CheckCircle, Clock, MagnifyingGlass, QrCode, XCircle } from '@phosphor-icons/react';
import { PublicLayout } from '../../layouts/PublicLayout';
import { Badge } from '../../components/ui/Badge';
import { Button } from '../../components/ui/Button';
import { Card, CardBody } from '../../components/ui/Card';
import { EmptyState } from '../../components/ui/EmptyState';
import { formatDateID, formatDateTimeID } from '../../lib/utils';

export default function RegistrationStatus({ email: initialEmail = '', registrations = [] }) {
    const [email, setEmail] = useState(initialEmail);

    const handleSearch = (e) => {
        e.preventDefault();
        if (!email.trim()) return;
        router.get('/registration-status', { email: email.trim() }, { preserveState: true });
    };

    return (
        <PublicLayout>
            <Head title="Cek Status Pendaftaran" />

            <div className="mx-auto max-w-3xl px-4 py-12 sm:px-6 lg:px-8">
                <h1 className="font-serif text-3xl text-[#141413] sm:text-4xl">
                    Cek Status Pendaftaran
                </h1>
                <p className="mt-2 text-sm text-[#5C5A55]">
                    Masukkan email yang Anda gunakan saat mendaftar untuk melihat status persetujuan dan membuka tiket QR Anda.
                </p>

                <form onSubmit={handleSearch} className="mt-6 flex flex-col gap-2.5 sm:flex-row">
                    <div className="relative flex-1">
                        <MagnifyingGlass size={18} className="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-[#78756E]" />
                        <input
                            type="email"
                            required
                            value={email}
                            onChange={(e) => setEmail(e.target.value)}
                            placeholder="Contoh: gita.savitri@example.id"
                            className="w-full min-h-[48px] rounded-lg border border-[#D8D4CA] bg-white pl-10 pr-4 text-sm text-[#141413] focus:border-[#0F5132] focus:outline-none focus:ring-3 focus:ring-[#0F5132]/15"
                        />
                    </div>
                    <Button type="submit" size="lg">
                        Cari Pendaftaran
                    </Button>
                </form>

                {initialEmail && (
                    <div className="mt-8 space-y-4">
                        {registrations.length === 0 ? (
                            <EmptyState
                                icon={MagnifyingGlass}
                                title="Data pendaftaran tidak ditemukan"
                                description={`Tidak ada pendaftaran dengan email "${initialEmail}". Periksa kembali penulisan email Anda.`}
                            />
                        ) : (
                            registrations.map((reg) => (
                                <Card key={reg.id}>
                                    <CardBody className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                                        <div className="space-y-1.5">
                                            <div className="flex flex-wrap items-center gap-2">
                                                {reg.status === 'approved' && (
                                                    <Badge tone="emerald">
                                                        <CheckCircle size={14} weight="fill" />
                                                        Disetujui
                                                    </Badge>
                                                )}
                                                {reg.status === 'pending' && (
                                                    <Badge tone="amber">
                                                        <Clock size={14} weight="fill" />
                                                        Menunggu Persetujuan
                                                    </Badge>
                                                )}
                                                {reg.status === 'rejected' && (
                                                    <Badge tone="crimson">
                                                        <XCircle size={14} weight="fill" />
                                                        Ditolak
                                                    </Badge>
                                                )}
                                                <span className="text-xs text-[#5C5A55]">
                                                    Didaftarkan {formatDateTimeID(reg.registered_at)}
                                                </span>
                                            </div>

                                            <h2 className="text-base font-semibold text-[#141413]">
                                                {reg.event?.event_name}
                                            </h2>
                                            <p className="text-xs text-[#5C5A55]">
                                                {formatDateID(reg.event?.event_date)} • {reg.event?.event_location}
                                            </p>

                                            {reg.status === 'rejected' && reg.rejection_reason && (
                                                <p className="mt-2 rounded-lg border border-[#FECACA] bg-[#FEF2F2] px-3 py-2 text-xs text-[#991B1B]">
                                                    Alasan penolakan: {reg.rejection_reason}
                                                </p>
                                            )}
                                        </div>

                                        <div className="shrink-0">
                                            {reg.status === 'approved' && reg.qr_code ? (
                                                <Link
                                                    href={`/ticket/${reg.qr_code}`}
                                                    className="inline-flex min-h-[44px] items-center gap-2 rounded-lg bg-[#0F5132] px-4 py-2 text-sm font-medium text-white hover:bg-[#0B3D26] transition-colors"
                                                >
                                                    <QrCode size={18} weight="duotone" />
                                                    Buka Tiket QR
                                                </Link>
                                            ) : (
                                                <span className="text-xs font-medium text-[#78756E]">
                                                    {reg.status === 'pending' ? 'Sedang ditinjau panitia' : 'Tiket tidak diterbitkan'}
                                                </span>
                                            )}
                                        </div>
                                    </CardBody>
                                </Card>
                            ))
                        )}
                    </div>
                )}
            </div>
        </PublicLayout>
    );
}
