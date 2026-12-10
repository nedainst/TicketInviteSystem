import { useState } from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Check, Copy, Printer, Ticket } from '@phosphor-icons/react';
import { PublicLayout } from '../../layouts/PublicLayout';
import { Button } from '../../components/ui/Button';
import { Card, CardBody, CardHeader } from '../../components/ui/Card';
import { EmptyState } from '../../components/ui/EmptyState';
import { Field, Textarea } from '../../components/ui/Input';
import { TicketCard } from '../../components/ui/TicketCard';

export default function TicketPass({ found, searchedCode, type, ticket }) {
    const [copied, setCopied] = useState(false);

    const { data, setData, post, processing } = useForm({
        rsvp_status: ticket?.rsvp_status === 'declined' ? 'declined' : 'confirmed',
        rsvp_notes: ticket?.rsvp_notes || '',
    });

    const handleCopyLink = async () => {
        try {
            await navigator.clipboard.writeText(window.location.href);
            setCopied(true);
            setTimeout(() => setCopied(false), 2500);
        } catch {
            // ignore clipboard failure
        }
    };

    const handleRsvp = (e) => {
        e.preventDefault();
        post(`/ticket/${ticket.code}/rsvp`, { preserveScroll: true });
    };

    return (
        <PublicLayout>
            <Head title={found ? `Tiket ${ticket.code}` : 'Tiket Tidak Ditemukan'} />

            <div className="mx-auto max-w-4xl px-4 py-8 sm:px-6 lg:px-8">
                <div className="no-print mb-6 flex flex-wrap items-center justify-between gap-3">
                    <Link
                        href="/"
                        className="inline-flex items-center gap-1.5 text-sm font-medium text-[#5C5A55] hover:text-[#141413]"
                    >
                        <ArrowLeft size={16} />
                        Kembali ke Beranda
                    </Link>

                    {found && (
                        <div className="flex flex-wrap items-center gap-2">
                            <Button variant="outline" size="sm" onClick={handleCopyLink}>
                                {copied ? <Check size={16} weight="bold" /> : <Copy size={16} />}
                                {copied ? 'Tautan Disalin' : 'Salin Tautan'}
                            </Button>
                            <Button variant="primary" size="sm" onClick={() => window.print()}>
                                <Printer size={16} />
                                Cetak / Simpan PDF
                            </Button>
                        </div>
                    )}
                </div>

                {!found ? (
                    <EmptyState
                        icon={Ticket}
                        title="Kode tiket tidak ditemukan"
                        description={`Kode "${searchedCode}" tidak terdaftar atau pendaftaran belum disetujui panitia.`}
                        action={
                            <Link
                                href="/"
                                className="inline-flex min-h-[44px] items-center rounded-lg bg-[#0F5132] px-4 py-2 text-sm font-medium text-white hover:bg-[#0B3D26]"
                            >
                                Kembali ke Portal Acara
                            </Link>
                        }
                    />
                ) : (
                    <div className="space-y-8">
                        <TicketCard ticket={ticket} type={type} />

                        {/* RSVP Confirmation for Invited Guests */}
                        {type === 'invitation' && (
                            <Card className="no-print mx-auto max-w-2xl">
                                <CardHeader>
                                    <h2 className="text-base font-semibold text-[#141413]">Konfirmasi Kehadiran (RSVP)</h2>
                                    <p className="mt-0.5 text-xs text-[#5C5A55]">
                                        Beri tahu panitia apakah Anda dapat menghadiri acara ini agar persiapan kursi lebih akurat.
                                    </p>
                                </CardHeader>
                                <CardBody>
                                    <form onSubmit={handleRsvp} className="space-y-4">
                                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                            <label
                                                className={`flex min-h-[48px] cursor-pointer items-center gap-3 rounded-lg border p-3.5 transition-colors ${
                                                    data.rsvp_status === 'confirmed'
                                                        ? 'border-[#0F5132] bg-[#EAF5EF] text-[#0F5132]'
                                                        : 'border-[#D8D4CA] bg-white text-[#141413]'
                                                }`}
                                            >
                                                <input
                                                    type="radio"
                                                    name="rsvp_status"
                                                    value="confirmed"
                                                    checked={data.rsvp_status === 'confirmed'}
                                                    onChange={() => setData('rsvp_status', 'confirmed')}
                                                    className="h-4 w-4 accent-[#0F5132]"
                                                />
                                                <span className="text-sm font-semibold">Saya akan hadir</span>
                                            </label>

                                            <label
                                                className={`flex min-h-[48px] cursor-pointer items-center gap-3 rounded-lg border p-3.5 transition-colors ${
                                                    data.rsvp_status === 'declined'
                                                        ? 'border-[#B91C1C] bg-[#FEF2F2] text-[#991B1B]'
                                                        : 'border-[#D8D4CA] bg-white text-[#141413]'
                                                }`}
                                            >
                                                <input
                                                    type="radio"
                                                    name="rsvp_status"
                                                    value="declined"
                                                    checked={data.rsvp_status === 'declined'}
                                                    onChange={() => setData('rsvp_status', 'declined')}
                                                    className="h-4 w-4 accent-[#B91C1C]"
                                                />
                                                <span className="text-sm font-semibold">Berhalangan hadir</span>
                                            </label>
                                        </div>

                                        <Field label="Pesan untuk Panitia (Opsional)" htmlFor="rsvp-notes">
                                            <Textarea
                                                id="rsvp-notes"
                                                rows={2}
                                                value={data.rsvp_notes}
                                                onChange={(e) => setData('rsvp_notes', e.target.value)}
                                                placeholder="Contoh: Datang pukul 09.15 WIB, atau kebutuhan khusus lainnya"
                                            />
                                        </Field>

                                        <Button type="submit" disabled={processing}>
                                            {processing ? 'Menyimpan...' : 'Simpan Konfirmasi RSVP'}
                                        </Button>
                                    </form>
                                </CardBody>
                            </Card>
                        )}
                    </div>
                )}
            </div>
        </PublicLayout>
    );
}
