import { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import { ClockCounterClockwise, MagnifyingGlass } from '@phosphor-icons/react';
import { AdminLayout } from '../../layouts/AdminLayout';
import { Badge } from '../../components/ui/Badge';
import { Button } from '../../components/ui/Button';
import { Card } from '../../components/ui/Card';
import { EmptyState } from '../../components/ui/EmptyState';
import { Input, Select } from '../../components/ui/Input';
import { formatDateTimeID } from '../../lib/utils';

export default function ActivityLogs({ logs, actions = [], filters }) {
    const [search, setSearch] = useState(filters?.search || '');
    const [action, setAction] = useState(filters?.action || 'all');

    const applyFilter = (nextSearch, nextAction) => {
        router.get(
            '/admin/activity-logs',
            { search: nextSearch, action: nextAction },
            { preserveState: true, replace: true }
        );
    };

    const rows = logs?.data || [];

    return (
        <AdminLayout
            title="Log Aktivitas & Audit"
            subtitle="Rekam jejak seluruh aksi penting panitia untuk kebutuhan audit dan keamanan."
        >
            <Head title="Log Aktivitas" />

            <div className="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        applyFilter(search, action);
                    }}
                    className="flex flex-1 max-w-md gap-2"
                >
                    <div className="relative flex-1">
                        <MagnifyingGlass size={17} className="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-[#78756E]" />
                        <Input
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Cari deskripsi, aksi, atau alamat IP..."
                            className="pl-10"
                        />
                    </div>
                    <Button type="submit" variant="secondary">
                        Cari
                    </Button>
                </form>

                <Select
                    value={action}
                    onChange={(e) => {
                        setAction(e.target.value);
                        applyFilter(search, e.target.value);
                    }}
                    className="w-56"
                    aria-label="Filter jenis aksi"
                >
                    <option value="all">Semua Jenis Aksi</option>
                    {actions.map((act) => (
                        <option key={act} value={act}>
                            {act}
                        </option>
                    ))}
                </Select>
            </div>

            {rows.length === 0 ? (
                <EmptyState
                    icon={ClockCounterClockwise}
                    title="Belum ada log aktivitas"
                    description="Aktivitas login, pembuatan acara, persetujuan, dan pemindaian QR akan tercatat otomatis di sini."
                />
            ) : (
                <Card className="overflow-hidden">
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-[#EFECE6] bg-[#FAF9F7] text-xs font-semibold uppercase tracking-wider text-[#5C5A55]">
                                <tr>
                                    <th className="px-5 py-3.5">Waktu</th>
                                    <th className="px-5 py-3.5">Pengguna</th>
                                    <th className="px-5 py-3.5">Aksi</th>
                                    <th className="px-5 py-3.5">Deskripsi</th>
                                    <th className="px-5 py-3.5">Alamat IP</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-[#EFECE6]">
                                {rows.map((log) => (
                                    <tr key={log.id} className="hover:bg-[#FAF9F7]/70">
                                        <td className="px-5 py-3.5 whitespace-nowrap text-xs text-[#5C5A55]">
                                            {formatDateTimeID(log.created_at)}
                                        </td>
                                        <td className="px-5 py-3.5">
                                            <p className="font-semibold text-[#141413]">{log.user?.name || 'Sistem'}</p>
                                            {log.user?.username && (
                                                <p className="font-mono text-[11px] text-[#78756E]">@{log.user.username}</p>
                                            )}
                                        </td>
                                        <td className="px-5 py-3.5">
                                            <Badge tone="neutral">
                                                <span className="font-mono">{log.action}</span>
                                            </Badge>
                                        </td>
                                        <td className="px-5 py-3.5 text-sm text-[#45433E]">{log.description}</td>
                                        <td className="px-5 py-3.5 font-mono text-xs text-[#5C5A55]">
                                            {log.ip_address || '-'}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>

                    {logs?.links?.length > 3 && (
                        <div className="flex flex-wrap items-center justify-between gap-2 border-t border-[#EFECE6] px-5 py-3">
                            <p className="text-xs text-[#5C5A55]">
                                Menampilkan {logs.from || 0} sampai {logs.to || 0} dari {logs.total} log
                            </p>
                            <div className="flex gap-1">
                                {logs.links.map((link, idx) => (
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
