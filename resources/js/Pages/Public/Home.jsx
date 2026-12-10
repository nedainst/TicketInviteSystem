import { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import {
    ArrowRight,
    CalendarBlank,
    Clock,
    MagnifyingGlass,
    MapPin,
    QrCode,
    Ticket,
    Users,
} from '@phosphor-icons/react';
import { PublicLayout } from '../../layouts/PublicLayout';
import { Badge } from '../../components/ui/Badge';
import { Button } from '../../components/ui/Button';
import { Card } from '../../components/ui/Card';
import { EmptyState } from '../../components/ui/EmptyState';
import { formatDateID, formatTime } from '../../lib/utils';

export default function Home({ events = [], metrics }) {
    const [ticketCode, setTicketCode] = useState('');

    const handleLookup = (e) => {
        e.preventDefault();
        const trimmed = ticketCode.trim();
        if (!trimmed) return;
        router.visit(`/ticket/${encodeURIComponent(trimmed)}`);
    };

    const activeEvents = events.filter((e) => e.status === 'active');
    const pastEvents = events.filter((e) => e.status === 'completed');

    return (
        <PublicLayout>
            <Head title="Portal Undangan & Tiket Acara" />

            {/* Hero Section */}
            <section className="border-b border-[#E6E3DC] bg-white">
                <div className="mx-auto max-w-6xl px-4 py-12 sm:px-6 sm:py-16 lg:px-8 lg:py-20">
                    <div className="grid grid-cols-1 gap-10 lg:grid-cols-12 lg:items-end">
                        <div className="lg:col-span-7">
                            <h1 className="font-serif text-4xl leading-[1.1] tracking-tight text-[#141413] sm:text-5xl lg:text-[56px]">
                                Kelola undangan digital dan presensi QR dalam satu alur yang tertib.
                            </h1>
                            <p className="mt-5 max-w-2xl text-base leading-relaxed text-[#5C5A55] sm:text-lg">
                                Daftarkan diri ke acara yang tersedia, akses tiket QR langsung dari peramban, dan pantau kehadiran peserta secara langsung tanpa kertas.
                            </p>

                            {/* Direct Ticket Lookup */}
                            <form
                                onSubmit={handleLookup}
                                className="mt-8 flex flex-col gap-2.5 sm:flex-row sm:items-center max-w-xl"
                            >
                                <div className="relative flex-1">
                                    <MagnifyingGlass
                                        size={18}
                                        className="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-[#78756E]"
                                    />
                                    <input
                                        type="text"
                                        value={ticketCode}
                                        onChange={(e) => setTicketCode(e.target.value)}
                                        placeholder="Masukkan kode tiket (contoh: REG-01-GITA88)"
                                        aria-label="Masukkan kode tiket atau undangan"
                                        className="w-full min-h-[48px] rounded-lg border border-[#D8D4CA] bg-[#FAF9F7] pl-10 pr-4 text-sm font-mono text-[#141413] placeholder:font-sans placeholder:text-[#8A877F] focus:border-[#0F5132] focus:bg-white focus:outline-none focus:ring-3 focus:ring-[#0F5132]/15"
                                    />
                                </div>
                                <Button type="submit" size="lg" className="shrink-0">
                                    <QrCode size={18} weight="duotone" />
                                    Buka Tiket
                                </Button>
                            </form>
                            <p className="mt-2.5 text-xs text-[#5C5A55]">
                                Sudah mendaftar online?{' '}
                                <Link href="/registration-status" className="font-medium text-[#0F5132] underline underline-offset-2 hover:text-[#0B3D26]">
                                    Cek status persetujuan dengan email Anda
                                </Link>
                            </p>
                        </div>

                        {/* Live Data Strip from Database */}
                        <div className="lg:col-span-5">
                            <div className="rounded-xl border border-[#E6E3DC] bg-[#FAF9F7] p-6">
                                <p className="text-xs font-semibold uppercase tracking-wider text-[#5C5A55]">
                                    Ringkasan Sistem Saat Ini
                                </p>
                                <dl className="mt-4 grid grid-cols-3 gap-4 border-t border-[#E6E3DC] pt-4">
                                    <div>
                                        <dt className="text-xs text-[#5C5A55]">Acara Aktif</dt>
                                        <dd className="mt-1 font-mono text-2xl font-semibold text-[#141413]">
                                            {metrics?.active_events ?? 0}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt className="text-xs text-[#5C5A55]">Tiket Terbit</dt>
                                        <dd className="mt-1 font-mono text-2xl font-semibold text-[#141413]">
                                            {metrics?.total_passes ?? 0}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt className="text-xs text-[#5C5A55]">Tercatat Hadir</dt>
                                        <dd className="mt-1 font-mono text-2xl font-semibold text-[#0F5132]">
                                            {metrics?.total_checkins ?? 0}
                                        </dd>
                                    </div>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {/* Active Events Section */}
            <section className="mx-auto max-w-6xl px-4 py-12 sm:px-6 lg:px-8">
                <div className="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <h2 className="text-2xl font-bold tracking-tight text-[#141413]">
                            Acara Terbuka
                        </h2>
                        <p className="mt-1 text-sm text-[#5C5A55]">
                            Pilih acara untuk melihat detail jadwal atau melakukan pendaftaran peserta.
                        </p>
                    </div>
                </div>

                {activeEvents.length === 0 ? (
                    <div className="mt-6">
                        <EmptyState
                            icon={CalendarBlank}
                            title="Belum ada acara aktif"
                            description="Acara baru yang dibuka oleh panitia akan tampil otomatis di halaman ini."
                        />
                    </div>
                ) : (
                    <div className="mt-6 grid grid-cols-1 gap-6 md:grid-cols-2">
                        {activeEvents.map((event) => {
                            const filled = (event.invitations_count || 0) + (event.approved_registrations_count || 0);
                            const quotaLabel = event.quota > 0 ? `${filled} / ${event.quota} kursi` : `${filled} peserta`;

                            return (
                                <Card key={event.id} className="flex flex-col justify-between overflow-hidden transition-colors hover:border-[#C9C4B8]">
                                    <div className="p-6">
                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                            <Badge tone="emerald">{event.category || 'Acara'}</Badge>
                                            <span className="text-xs font-medium text-[#5C5A55]">
                                                {event.registration_open ? 'Pendaftaran Dibuka' : 'Khusus Undangan'}
                                            </span>
                                        </div>

                                        <h3 className="mt-4 font-serif text-2xl leading-snug text-[#141413]">
                                            {event.event_name}
                                        </h3>

                                        {event.event_description && (
                                            <p className="mt-2 line-clamp-2 text-sm leading-relaxed text-[#5C5A55]">
                                                {event.event_description}
                                            </p>
                                        )}

                                        <div className="mt-5 space-y-2 border-t border-[#EFECE6] pt-4 text-sm text-[#45433E]">
                                            <div className="flex items-center gap-2.5">
                                                <CalendarBlank size={16} weight="duotone" className="text-[#0F5132] shrink-0" />
                                                <span>{formatDateID(event.event_date)}</span>
                                            </div>
                                            <div className="flex items-center gap-2.5">
                                                <Clock size={16} weight="duotone" className="text-[#0F5132] shrink-0" />
                                                <span>
                                                    {formatTime(event.event_time)}
                                                    {event.event_end_time ? ` - ${formatTime(event.event_end_time)}` : ''} WIB
                                                </span>
                                            </div>
                                            <div className="flex items-center gap-2.5">
                                                <MapPin size={16} weight="duotone" className="text-[#0F5132] shrink-0" />
                                                <span className="truncate">{event.event_location}</span>
                                            </div>
                                        </div>
                                    </div>

                                    <div className="flex items-center justify-between border-t border-[#EFECE6] bg-[#FAF9F7] px-6 py-3.5">
                                        <span className="inline-flex items-center gap-1.5 text-xs font-medium text-[#5C5A55]">
                                            <Users size={15} />
                                            {quotaLabel}
                                        </span>
                                        <Link
                                            href={`/events/${event.slug}`}
                                            className="inline-flex min-h-[38px] items-center gap-1.5 rounded-lg bg-[#0F5132] px-4 py-1.5 text-xs font-semibold text-white hover:bg-[#0B3D26] transition-colors"
                                        >
                                            <span>{event.registration_open ? 'Daftar Acara' : 'Lihat Detail'}</span>
                                            <ArrowRight size={14} weight="bold" />
                                        </Link>
                                    </div>
                                </Card>
                            );
                        })}
                    </div>
                )}

                {pastEvents.length > 0 && (
                    <div className="mt-14">
                        <h2 className="text-lg font-bold tracking-tight text-[#141413]">Arsip Acara Selesai</h2>
                        <div className="mt-4 divide-y divide-[#E6E3DC] rounded-xl border border-[#E6E3DC] bg-white">
                            {pastEvents.map((event) => (
                                <div key={event.id} className="flex flex-col gap-3 p-5 sm:flex-row sm:items-center sm:justify-between">
                                    <div>
                                        <div className="flex items-center gap-2">
                                            <Badge tone="neutral">Selesai</Badge>
                                            <span className="text-xs text-[#5C5A55]">{formatDateID(event.event_date)}</span>
                                        </div>
                                        <h3 className="mt-1.5 text-base font-semibold text-[#141413]">{event.event_name}</h3>
                                        <p className="text-xs text-[#5C5A55]">{event.event_location}</p>
                                    </div>
                                    <div className="flex items-center gap-4">
                                        <span className="font-mono text-xs text-[#5C5A55]">
                                            {event.attendances_count} hadir
                                        </span>
                                        <Link
                                            href={`/events/${event.slug}`}
                                            className="text-sm font-medium text-[#0F5132] hover:underline"
                                        >
                                            Detail
                                        </Link>
                                    </div>
                                </div>
                            ))}
                        </div>
                    </div>
                )}
            </section>
        </PublicLayout>
    );
}
