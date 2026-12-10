import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, CalendarBlank, Clock, MapPin, UserCircle, Users } from '@phosphor-icons/react';
import { PublicLayout } from '../../layouts/PublicLayout';
import { Badge } from '../../components/ui/Badge';
import { Button } from '../../components/ui/Button';
import { Card, CardBody, CardHeader } from '../../components/ui/Card';
import { Field, Input, Textarea } from '../../components/ui/Input';
import { formatDateID, formatTime } from '../../lib/utils';

export default function EventDetail({ event, filledSeats, remainingQuota }) {
    const { data, setData, post, processing, errors } = useForm({
        name: '',
        email: '',
        phone: '',
        organization: '',
        address: '',
        notes: '',
    });

    const handleSubmit = (e) => {
        e.preventDefault();
        post(`/events/${event.slug}/register`);
    };

    const isOpen = event.status === 'active' && event.registration_open && (remainingQuota === null || remainingQuota > 0);

    return (
        <PublicLayout>
            <Head title={event.event_name} />

            <div className="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
                <Link
                    href="/"
                    className="inline-flex items-center gap-1.5 text-sm font-medium text-[#5C5A55] hover:text-[#141413]"
                >
                    <ArrowLeft size={16} />
                    Kembali ke Daftar Acara
                </Link>

                <div className="mt-6 grid grid-cols-1 gap-8 lg:grid-cols-12">
                    {/* Event Information */}
                    <div className="lg:col-span-7 space-y-6">
                        <div>
                            <div className="flex flex-wrap items-center gap-2">
                                <Badge tone="emerald">{event.category || 'Acara'}</Badge>
                                <Badge tone={event.status === 'active' ? 'slate' : 'neutral'}>
                                    {event.status === 'active' ? 'Aktif' : event.status === 'completed' ? 'Selesai' : 'Draf'}
                                </Badge>
                            </div>
                            <h1 className="mt-4 font-serif text-3xl leading-tight text-[#141413] sm:text-4xl">
                                {event.event_name}
                            </h1>
                            {event.organizer && (
                                <p className="mt-2 inline-flex items-center gap-1.5 text-sm text-[#5C5A55]">
                                    <UserCircle size={17} weight="duotone" />
                                    Penyelenggara: <span className="font-medium text-[#141413]">{event.organizer}</span>
                                </p>
                            )}
                        </div>

                        <Card>
                            <CardBody className="grid grid-cols-1 gap-5 sm:grid-cols-2">
                                <div className="flex items-start gap-3">
                                    <CalendarBlank size={20} weight="duotone" className="mt-0.5 text-[#0F5132] shrink-0" />
                                    <div>
                                        <p className="text-xs font-medium text-[#5C5A55]">Tanggal Pelaksanaan</p>
                                        <p className="mt-0.5 text-sm font-semibold text-[#141413]">{formatDateID(event.event_date)}</p>
                                    </div>
                                </div>
                                <div className="flex items-start gap-3">
                                    <Clock size={20} weight="duotone" className="mt-0.5 text-[#0F5132] shrink-0" />
                                    <div>
                                        <p className="text-xs font-medium text-[#5C5A55]">Waktu</p>
                                        <p className="mt-0.5 text-sm font-semibold text-[#141413]">
                                            {formatTime(event.event_time)}
                                            {event.event_end_time ? ` - ${formatTime(event.event_end_time)}` : ''} WIB
                                        </p>
                                    </div>
                                </div>
                                <div className="flex items-start gap-3 sm:col-span-2">
                                    <MapPin size={20} weight="duotone" className="mt-0.5 text-[#0F5132] shrink-0" />
                                    <div>
                                        <p className="text-xs font-medium text-[#5C5A55]">Lokasi Acara</p>
                                        <p className="mt-0.5 text-sm font-semibold text-[#141413]">{event.event_location}</p>
                                    </div>
                                </div>
                                <div className="flex items-start gap-3 sm:col-span-2 border-t border-[#EFECE6] pt-4">
                                    <Users size={20} weight="duotone" className="mt-0.5 text-[#0F5132] shrink-0" />
                                    <div className="w-full">
                                        <div className="flex items-center justify-between text-xs">
                                            <span className="font-medium text-[#5C5A55]">Kapasitas Peserta</span>
                                            <span className="font-mono font-semibold text-[#141413]">
                                                {event.quota > 0
                                                    ? `${filledSeats} / ${event.quota} terisi (sisa ${remainingQuota})`
                                                    : `${filledSeats} peserta terdaftar`}
                                            </span>
                                        </div>
                                        {event.quota > 0 && (
                                            <div className="mt-2 h-2 w-full overflow-hidden rounded-full bg-[#EFECE6]">
                                                <div
                                                    className="h-full rounded-full bg-[#0F5132]"
                                                    style={{ width: `${Math.min(100, Math.round((filledSeats / event.quota) * 100))}%` }}
                                                />
                                            </div>
                                        )}
                                    </div>
                                </div>
                            </CardBody>
                        </Card>

                        {event.event_description && (
                            <div className="space-y-2">
                                <h2 className="text-base font-semibold text-[#141413]">Deskripsi Acara</h2>
                                <p className="whitespace-pre-line text-sm leading-relaxed text-[#45433E]">
                                    {event.event_description}
                                </p>
                            </div>
                        )}
                    </div>

                    {/* Registration Form */}
                    <div className="lg:col-span-5">
                        <Card className="sticky top-24">
                            <CardHeader>
                                <h2 className="text-base font-semibold text-[#141413]">Formulir Pendaftaran Peserta</h2>
                                <p className="mt-0.5 text-xs text-[#5C5A55]">
                                    Setelah disetujui panitia, Anda akan mendapatkan kode QR untuk check-in.
                                </p>
                            </CardHeader>
                            <CardBody>
                                {!isOpen ? (
                                    <div className="rounded-lg border border-[#E6E3DC] bg-[#FAF9F7] p-4 text-sm text-[#5C5A55]">
                                        {remainingQuota === 0
                                            ? 'Kuota peserta untuk acara ini telah terpenuhi.'
                                            : 'Pendaftaran online untuk acara ini sedang ditutup.'}
                                    </div>
                                ) : (
                                    <form onSubmit={handleSubmit} className="space-y-4">
                                        <Field label="Nama Lengkap" htmlFor="reg-name" required error={errors.name}>
                                            <Input
                                                id="reg-name"
                                                value={data.name}
                                                onChange={(e) => setData('name', e.target.value)}
                                                placeholder="Masukkan nama lengkap sesuai identitas"
                                                error={errors.name}
                                                required
                                            />
                                        </Field>

                                        <Field label="Alamat Email" htmlFor="reg-email" required error={errors.email}>
                                            <Input
                                                id="reg-email"
                                                type="email"
                                                value={data.email}
                                                onChange={(e) => setData('email', e.target.value)}
                                                placeholder="nama@instansi.id"
                                                error={errors.email}
                                                required
                                            />
                                        </Field>

                                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                            <Field label="Nomor WhatsApp / Telepon" htmlFor="reg-phone" error={errors.phone}>
                                                <Input
                                                    id="reg-phone"
                                                    value={data.phone}
                                                    onChange={(e) => setData('phone', e.target.value)}
                                                    placeholder="0812xxxxxxxx"
                                                    error={errors.phone}
                                                />
                                            </Field>
                                            <Field label="Instansi / Organisasi" htmlFor="reg-org" error={errors.organization}>
                                                <Input
                                                    id="reg-org"
                                                    value={data.organization}
                                                    onChange={(e) => setData('organization', e.target.value)}
                                                    placeholder="Perusahaan / Kampus"
                                                    error={errors.organization}
                                                />
                                            </Field>
                                        </div>

                                        <Field label="Alamat Domisili" htmlFor="reg-address" error={errors.address}>
                                            <Input
                                                id="reg-address"
                                                value={data.address}
                                                onChange={(e) => setData('address', e.target.value)}
                                                placeholder="Kota atau alamat singkat"
                                                error={errors.address}
                                            />
                                        </Field>

                                        <Field label="Catatan Tambahan (Opsional)" htmlFor="reg-notes" error={errors.notes}>
                                            <Textarea
                                                id="reg-notes"
                                                rows={2}
                                                value={data.notes}
                                                onChange={(e) => setData('notes', e.target.value)}
                                                placeholder="Kebutuhan khusus atau pertanyaan untuk panitia"
                                                error={errors.notes}
                                            />
                                        </Field>

                                        <Button type="submit" size="lg" className="w-full" disabled={processing}>
                                            {processing ? 'Mengirim Pendaftaran...' : 'Kirim Pendaftaran'}
                                        </Button>
                                    </form>
                                )}
                            </CardBody>
                        </Card>
                    </div>
                </div>
            </div>
        </PublicLayout>
    );
}
