import { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import { ChartBar, DownloadSimple, MagnifyingGlass } from '@phosphor-icons/react';
import { AdminLayout } from '../../layouts/AdminLayout';
import { Badge } from '../../components/ui/Badge';
import { Button } from '../../components/ui/Button';
import { Card, CardBody } from '../../components/ui/Card';
import { EmptyState } from '../../components/ui/EmptyState';
import { Input, Select } from '../../components/ui/Input';
import { formatDateTimeID } from '../../lib/utils';

export default function Reports({ attendances, events = [], summary, filters }) {
    const [search, setSearch] = useState(filters?.search || '');
    const [eventId, setEventId] = useState(filters?.event_id || 'all');
    const [source, setSource] = useState(filters?.source || 'all');

    const applyFilter = (nextSearch, nextEvent, nextSource) => {
        router.get(
            '/admin/reports',
            { search: nextSearch, event_id: nextEvent, source: nextSource },
            { preserveState: true, replace: true }
        );
    };

    const exportHref = `/admin/reports/export?event_id=${encodeURIComponent(eventId)}&source=${encodeURIComponent(source)}`;
    const rows = attendances?.data || [];

    return (
        <AdminLayout
            title="Laporan Kehadiran"
            subtitle="Rekap lengkap tamu yang telah melakukan check-in beserta opsi ekspor CSV."
            actions={
                <a
                    href={exportHref}
                    className="inline-flex min-h-[38px] items-center gap-1.5 rounded-lg bg-[#0F5132] px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-[#0B3D26] transition-colors"
                >
                    <DownloadSimple size={16} weight="bold" />
                    Ekspor CSV
                </a>
            }
        >
            <Head title="Laporan Kehadiran" />

            {/* Summary Strip */}
            <div className="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
                <Card>
                    <CardBody className="p-4">
                        <p className="text-xs text-[#5C5A55]">Total Check-In</p>
                        <p className="mt-1 font-mono text-2xl font-bold text-[#0F5132]">{summary?.total_checkins ?? 0}</p>
                    </CardBody>
                </Card>
                <Card>
                    <CardBody className="p-4">
                        <p className="text-xs text-[#5C5A55]">Tingkat Kehadiran</p>
                        <p className="mt-1 font-mono text-2xl font-bold text-[#141413]">{summary?.attendance_rate ?? 0}%</p>
                    </CardBody>
                </Card>
                <Card>
                    <CardBody className="p-4">
                        <p className="text-xs text-[#5C5A55]">Via Undangan</p>
                        <p className="mt-1 font-mono text-2xl font-bold text-[#141413]">{summary?.by_invitation ?? 0}</p>
                    </CardBody>
                </Card>
                <Card>
                    <CardBody className="p-4">
                        <p className="text-xs text-[#5C5A55]">Via Registrasi Online</p>
                        <p className="mt-1 font-mono text-2xl font-bold text-[#141413]">{summary?.by_registration ?? 0}</p>
                    </CardBody>
                </Card>
            </div>

            {/* Filter Bar */}
            <div className="mb-5 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        applyFilter(search, eventId, source);
                    }}
                    className="flex flex-1 max-w-md gap-2"
                >
                    <div className="relative flex-1">
                        <MagnifyingGlass size={17} className="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-[#78756E]" />
                        <Input
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Cari nama tamu atau kode tiket..."
                            className="pl-10"
                        />
                    </div>
                    <Button type="submit" variant="secondary">
                        Cari
                    </Button>
                </form>

                <div className="flex flex-wrap items-center gap-2">
                    <Select
                        value={eventId}
                        onChange={(e) => {
                            setEventId(e.target.value);
                            applyFilter(search, e.target.value, source);
                        }}
                        className="w-56"
                        aria-label="Filter acara"
                    >
                        <option value="all">Semua Acara</option>
                        {events.map((ev) => (
                            <option key={ev.id} value={ev.id}>
                                {ev.event_name}
                            </option>
                        ))}
                    </Select>

                    <Select
                        value={source}
                        onChange={(e) => {
                            setSource(e.target.value);
                            applyFilter(search, eventId, e.target.value);
                        }}
                        className="w-44"
                        aria-label="Filter sumber"
                    >
                        <option value="all">Semua Sumber</option>
                        <option value="invitation">Undangan</option>
                        <option value="registration">Registrasi Online</option>
                    </Select>
                </div>
            </div>

            {rows.length === 0 ? (
                <EmptyState
                    icon={ChartBar}
                    title="Belum ada data kehadiran"
                    description="Data kehadiran akan muncul otomatis setelah petugas memindai tiket tamu di halaman Scanner QR."
                />
            ) : (
                <Card className="overflow-hidden">
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-[#EFECE6] bg-[#FAF9F7] text-xs font-semibold uppercase tracking-wider text-[#5C5A55]">
                                <tr>
                                    <th className="px-5 py-3.5">Nama Tamu</th>
                                    <th className="px-5 py-3.5">Kode Tiket</th>
                                    <th className="px-5 py-3.5">Acara</th>
                                    <th className="px-5 py-3.5">Sumber</th>
                                    <th className="px-5 py-3.5">Waktu Check-In</th>
                                    <th className="px-5 py-3.5">Petugas</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[#EFECE6]">
                                {rows.map((row) => (
                                    <tr key={row.id} className="hover:bg-[#FAF9F7]/70">
                                        <td className="px-5 py-3.5">
                                            <p className="font-semibold text-[#141413]">{row.guest_name}</p>
                                            <p className="text-xs text-[#5C5A55]">
                                                {row.invitation?.guest_organization || row.registration?.organization || '-'}
                                            </p>
                                        </td>
                                        <td className="px-5 py-3.5 font-mono text-xs font-semibold text-[#141413]">
                                            {row.scanned_code}
                                        </td>
                                        <td className="px-5 py-3.5 text-sm text-[#141413]">
                                            {row.event?.event_name}
                                        </td>
                                        <td className="px-5 py-3.5">
                                            <Badge tone={row.source === 'invitation' ? 'emerald' : 'slate'}>
                                                {row.source === 'invitation'
                                                    ? `Undangan (${row.invitation?.ticket_tier || 'Reguler'})`
                                                    : 'Registrasi Online'}
                                            </Badge>
                                        </td>
                                        <td className="px-5 py-3.5 text-xs text-[#45433E]">
                                            {formatDateTimeID(row.scan_time)}
                                        </td>
                                        <td className="px-5 py-3.5 text-xs text-[#5C5A55]">
                                            {row.scanner?.name || 'Sistem'}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>

                    {attendances?.links?.length > 3 && (
                        <div className="flex flex-wrap items-center justify-between gap-2 border-t border-[#EFECE6] px-5 py-3">
                            <p className="text-xs text-[#5C5A55]">
                                Menampilkan {attendances.from || 0} sampai {attendances.to || 0} dari {attendances.total} catatan
                            </p>
                            <div className="flex gap-1">
                                {attendances.links.map((link, idx) => (
                                    <Link
                                        key={idx}
                                        href={link.url || '#'}
                                        preserveScroll
                                        className={`rounded-md px-3 py-1.5 text-xs font-medium ${
                                            link.active
                                                ? 'bg-[#0F5132] text-white'
                                                : link.url
                                                ? 'border border-[#E6E3DC] bg-white text-[#141413] hover:bg-[#F1EFEA]'
                                                : 'text-[#A09D95] pointer-events-none'
                                        }`}
                                        dangerouslySetInnerHTML={{ __html: link.label }}
                                    />
                                ))}
                            </div>
                        </div>
                    )}
                </Card>
            )}
        </AdminLayout>
    );
}
