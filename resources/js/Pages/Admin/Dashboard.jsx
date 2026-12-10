import { Head, Link, router } from '@inertiajs/react';
import {
    Area,
    AreaChart,
    Bar,
    BarChart,
    CartesianGrid,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';
import {
    ArrowsClockwise,
    CalendarCheck,
    CheckCircle,
    ClipboardText,
    QrCode,
    Ticket,
} from '@phosphor-icons/react';
import { AdminLayout } from '../../layouts/AdminLayout';
import { Badge } from '../../components/ui/Badge';
import { Button } from '../../components/ui/Button';
import { Card, CardBody, CardHeader } from '../../components/ui/Card';
import { formatDateTimeID } from '../../lib/utils';

export default function Dashboard({ stats, trendDays = [], eventBreakdown = [], recentCheckins = [], pendingQueue = [] }) {
    const handleRefresh = () => {
        router.reload({ preserveScroll: true });
    };

    const handleQuickApprove = (id) => {
        router.post(`/admin/registrations/${id}/approve`, {}, { preserveScroll: true });
    };

    return (
        <AdminLayout
            title="Ringkasan Operasional"
            subtitle="Pantau statistik kehadiran, antrean persetujuan, dan aktivitas check-in secara langsung."
            actions={
                <>
                    <Button variant="outline" size="sm" onClick={handleRefresh}>
                        <ArrowsClockwise size={16} />
                        Muat Ulang
                    </Button>
                    <Link
                        href="/admin/scanner"
                        className="inline-flex min-h-[38px] items-center gap-1.5 rounded-lg bg-[#0F5132] px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-[#0B3D26] transition-colors"
                    >
                        <QrCode size={16} weight="duotone" />
                        Buka Scanner QR
                    </Link>
                </>
            }
        >
            <Head title="Dashboard Admin" />

            {/* Summary Metrics Strip */}
            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <Card>
                    <CardBody className="p-5">
                        <div className="flex items-center justify-between">
                            <p className="text-xs font-medium text-[#5C5A55]">Tingkat Kehadiran</p>
                            <CheckCircle size={18} weight="duotone" className="text-[#0F5132]" />
                        </div>
                        <p className="mt-2 font-mono text-3xl font-bold text-[#0F5132]">{stats.attendance_rate}%</p>
                        <p className="mt-1 text-xs text-[#5C5A55]">
                            {stats.total_checkins} dari {stats.total_passes} tiket terbit
                        </p>
                    </CardBody>
                </Card>

                <Card>
                    <CardBody className="p-5">
                        <div className="flex items-center justify-between">
                            <p className="text-xs font-medium text-[#5C5A55]">Total Tiket Aktif</p>
                            <Ticket size={18} weight="duotone" className="text-[#141413]" />
                        </div>
                        <p className="mt-2 font-mono text-3xl font-bold text-[#141413]">{stats.total_passes}</p>
                        <p className="mt-1 text-xs text-[#5C5A55]">
                            {stats.total_invitations} undangan, {stats.approved_registrations} registrasi
                        </p>
                    </CardBody>
                </Card>

                <Card>
                    <CardBody className="p-5">
                        <div className="flex items-center justify-between">
                            <p className="text-xs font-medium text-[#5C5A55]">Acara Terdaftar</p>
                            <CalendarCheck size={18} weight="duotone" className="text-[#141413]" />
                        </div>
                        <p className="mt-2 font-mono text-3xl font-bold text-[#141413]">{stats.total_events}</p>
                        <p className="mt-1 text-xs text-[#5C5A55]">{stats.active_events} acara sedang aktif</p>
                    </CardBody>
                </Card>

                <Card>
                    <CardBody className="p-5">
                        <div className="flex items-center justify-between">
                            <p className="text-xs font-medium text-[#5C5A55]">Menunggu Persetujuan</p>
                            <ClipboardText size={18} weight="duotone" className="text-[#B45309]" />
                        </div>
                        <p className="mt-2 font-mono text-3xl font-bold text-[#141413]">{stats.pending_registrations}</p>
                        <Link
                            href="/admin/registrations?status=pending"
                            className="mt-1 inline-block text-xs font-medium text-[#0F5132] hover:underline"
                        >
                            Tinjau pendaftaran online
                        </Link>
                    </CardBody>
                </Card>
            </div>

            {/* Charts Row */}
            <div className="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-12">
                <Card className="lg:col-span-7">
                    <CardHeader>
                        <h2 className="text-sm font-semibold text-[#141413]">Tren Check-In 7 Hari Terakhir</h2>
                        <p className="text-xs text-[#5C5A55]">Jumlah pemindaian tiket valid per hari</p>
                    </CardHeader>
                    <CardBody>
                        <div className="h-64 w-full">
                            <ResponsiveContainer width="100%" height="100%">
                                <AreaChart data={trendDays} margin={{ top: 8, right: 8, left: -20, bottom: 0 }}>
                                    <CartesianGrid strokeDasharray="3 3" stroke="#EFECE6" vertical={false} />
                                    <XAxis dataKey="date" tick={{ fontSize: 12, fill: '#5C5A55' }} axisLine={false} tickLine={false} />
                                    <YAxis allowDecimals={false} tick={{ fontSize: 12, fill: '#5C5A55' }} axisLine={false} tickLine={false} />
                                    <Tooltip
                                        contentStyle={{
                                            backgroundColor: '#FFFFFF',
                                            borderColor: '#E6E3DC',
                                            borderRadius: '10px',
                                            fontSize: '12px',
                                        }}
                                        formatter={(value) => [`${value} tamu`, 'Check-In']}
                                    />
                                    <Area
                                        type="monotone"
                                        dataKey="checkins"
                                        stroke="#0F5132"
                                        strokeWidth={2}
                                        fill="#EAF5EF"
                                    />
                                </AreaChart>
                            </ResponsiveContainer>
                        </div>
                    </CardBody>
                </Card>

                <Card className="lg:col-span-5">
                    <CardHeader>
                        <h2 className="text-sm font-semibold text-[#141413]">Kehadiran per Acara</h2>
                        <p className="text-xs text-[#5C5A55]">Perbandingan tiket terbit vs tamu hadir</p>
                    </CardHeader>
                    <CardBody>
                        <div className="h-64 w-full">
                            <ResponsiveContainer width="100%" height="100%">
                                <BarChart data={eventBreakdown} margin={{ top: 8, right: 8, left: -20, bottom: 0 }}>
                                    <CartesianGrid strokeDasharray="3 3" stroke="#EFECE6" vertical={false} />
                                    <XAxis dataKey="short_name" tick={{ fontSize: 11, fill: '#5C5A55' }} axisLine={false} tickLine={false} />
                                    <YAxis allowDecimals={false} tick={{ fontSize: 12, fill: '#5C5A55' }} axisLine={false} tickLine={false} />
                                    <Tooltip
                                        contentStyle={{
                                            backgroundColor: '#FFFFFF',
                                            borderColor: '#E6E3DC',
                                            borderRadius: '10px',
                                            fontSize: '12px',
                                        }}
                                    />
                                    <Bar dataKey="total_guests" name="Total Tiket" fill="#D8D4CA" radius={[4, 4, 0, 0]} />
                                    <Bar dataKey="checked_in" name="Sudah Hadir" fill="#0F5132" radius={[4, 4, 0, 0]} />
                                </BarChart>
                            </ResponsiveContainer>
                        </div>
                    </CardBody>
                </Card>
            </div>

            {/* Bottom Operations Row */}
            <div className="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-12">
                {/* Recent Check-Ins */}
                <Card className="lg:col-span-7">
                    <CardHeader className="flex items-center justify-between">
                        <div>
                            <h2 className="text-sm font-semibold text-[#141413]">Check-In Terbaru</h2>
                            <p className="text-xs text-[#5C5A55]">Catatan kedatangan tamu terkini</p>
                        </div>
                        <Link href="/admin/reports" className="text-xs font-medium text-[#0F5132] hover:underline">
                            Lihat semua laporan
                        </Link>
                    </CardHeader>
                    <div className="divide-y divide-[#EFECE6]">
                        {recentCheckins.length === 0 ? (
                            <p className="px-6 py-8 text-center text-sm text-[#5C5A55]">Belum ada data check-in.</p>
                        ) : (
                            recentCheckins.map((item) => (
                                <div key={item.id} className="flex flex-wrap items-center justify-between gap-2 px-6 py-3.5">
                                    <div className="min-w-0">
                                        <p className="truncate text-sm font-semibold text-[#141413]">{item.guest_name}</p>
                                        <p className="truncate text-xs text-[#5C5A55]">{item.event?.event_name}</p>
                                    </div>
                                    <div className="flex items-center gap-2.5 text-right">
                                        <Badge tone={item.source === 'invitation' ? 'emerald' : 'slate'}>
                                            {item.source === 'invitation' ? 'Undangan' : 'Registrasi'}
                                        </Badge>
                                        <div>
                                            <p className="font-mono text-xs font-medium text-[#141413]">{item.scanned_code}</p>
                                            <p className="text-[11px] text-[#5C5A55]">{formatDateTimeID(item.scan_time)}</p>
                                        </div>
                                    </div>
                                </div>
                            ))
                        )}
                    </div>
                </Card>

                {/* Pending Approval Queue */}
                <Card className="lg:col-span-5">
                    <CardHeader className="flex items-center justify-between">
                        <div>
                            <h2 className="text-sm font-semibold text-[#141413]">Antrean Persetujuan</h2>
                            <p className="text-xs text-[#5C5A55]">Pendaftaran online menunggu verifikasi</p>
                        </div>
                        <Link href="/admin/registrations" className="text-xs font-medium text-[#0F5132] hover:underline">
                            Kelola semua
                        </Link>
                    </CardHeader>
                    <div className="divide-y divide-[#EFECE6]">
                        {pendingQueue.length === 0 ? (
                            <p className="px-6 py-8 text-center text-sm text-[#5C5A55]">
                                Tidak ada pendaftaran yang menunggu persetujuan.
                            </p>
                        ) : (
                            pendingQueue.map((reg) => (
                                <div key={reg.id} className="flex items-center justify-between gap-3 px-6 py-3.5">
                                    <div className="min-w-0">
                                        <p className="truncate text-sm font-semibold text-[#141413]">{reg.name}</p>
                                        <p className="truncate text-xs text-[#5C5A55]">{reg.event?.event_name}</p>
                                        <p className="truncate text-[11px] text-[#78756E]">{reg.email}</p>
                                    </div>
                                    <Button size="sm" onClick={() => handleQuickApprove(reg.id)}>
                                        Setujui
                                    </Button>
                                </div>
                            ))
                        )}
                    </div>
                </Card>
            </div>
        </AdminLayout>
    );
}
