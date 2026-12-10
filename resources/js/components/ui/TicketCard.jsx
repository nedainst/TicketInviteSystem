import { QRCodeSVG } from 'qrcode.react';
import { CalendarBlank, CheckCircle, Clock, MapPin, Ticket, User } from '@phosphor-icons/react';
import { Badge } from './Badge';
import { formatDateID, formatDateTimeID, formatTime } from '../../lib/utils';

export function TicketCard({ ticket, type }) {
    const event = ticket.event;
    const qrValue = ticket.code;

    return (
        <div className="relative mx-auto w-full max-w-2xl overflow-hidden rounded-2xl border border-[#DDD8CE] bg-white shadow-sm">
            {/* Top Band */}
            <div className="bg-[#0F5132] px-6 py-5 text-white sm:px-8 sm:py-6">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div className="flex items-center gap-2 text-xs font-medium tracking-wider uppercase text-[#CBE5D6]">
                        <Ticket size={16} weight="duotone" />
                        <span>{type === 'invitation' ? 'Undangan Resmi' : 'Tiket Peserta Terdaftar'}</span>
                    </div>
                    <span className="rounded-md border border-white/25 bg-white/10 px-2.5 py-0.5 text-xs font-semibold tracking-wide text-white">
                        {ticket.ticket_tier}
                    </span>
                </div>
                <h1 className="mt-3 font-serif text-3xl leading-tight tracking-tight text-white sm:text-4xl">
                    {event?.event_name}
                </h1>
                {event?.organizer && (
                    <p className="mt-1.5 text-sm text-[#D7EDE0]">Diselenggarakan oleh {event.organizer}</p>
                )}
            </div>

            {/* Body */}
            <div className="grid grid-cols-1 md:grid-cols-[1fr_auto]">
                {/* Left Details */}
                <div className="p-6 sm:p-8 space-y-6">
                    <div>
                        <p className="text-xs font-medium uppercase tracking-wider text-[#5C5A55]">Pemegang Tiket</p>
                        <div className="mt-1.5 flex items-center gap-2.5">
                            <User size={18} weight="duotone" className="text-[#0F5132] shrink-0" />
                            <p className="text-xl font-semibold text-[#141413]">{ticket.guest_name}</p>
                        </div>
                        {ticket.guest_organization && (
                            <p className="mt-0.5 pl-7 text-sm text-[#5C5A55]">{ticket.guest_organization}</p>
                        )}
                        {ticket.guest_email && (
                            <p className="mt-0.5 pl-7 text-xs text-[#5C5A55]">{ticket.guest_email}</p>
                        )}
                    </div>

                    <div className="grid grid-cols-1 gap-4 border-t border-[#EFECE6] pt-5 sm:grid-cols-2">
                        <div className="flex items-start gap-2.5">
                            <CalendarBlank size={18} weight="duotone" className="mt-0.5 text-[#0F5132] shrink-0" />
                            <div>
                                <p className="text-xs text-[#5C5A55]">Tanggal</p>
                                <p className="text-sm font-medium text-[#141413]">{formatDateID(event?.event_date)}</p>
                            </div>
                        </div>
                        <div className="flex items-start gap-2.5">
                            <Clock size={18} weight="duotone" className="mt-0.5 text-[#0F5132] shrink-0" />
                            <div>
                                <p className="text-xs text-[#5C5A55]">Waktu</p>
                                <p className="text-sm font-medium text-[#141413]">
                                    {formatTime(event?.event_time)}
                                    {event?.event_end_time ? ` - ${formatTime(event.event_end_time)}` : ''} WIB
                                </p>
                            </div>
                        </div>
                        <div className="flex items-start gap-2.5 sm:col-span-2">
                            <MapPin size={18} weight="duotone" className="mt-0.5 text-[#0F5132] shrink-0" />
                            <div>
                                <p className="text-xs text-[#5C5A55]">Lokasi</p>
                                <p className="text-sm font-medium text-[#141413]">{event?.event_location}</p>
                            </div>
                        </div>
                    </div>

                    <div className="flex flex-wrap items-center gap-2 border-t border-[#EFECE6] pt-4">
                        {ticket.checked_in ? (
                            <Badge tone="emerald">
                                <CheckCircle size={14} weight="fill" />
                                Sudah Check-In ({formatDateTimeID(ticket.scan_time)})
                            </Badge>
                        ) : (
                            <Badge tone="neutral">Belum Check-In</Badge>
                        )}
                        {type === 'invitation' && (
                            <Badge
                                tone={
                                    ticket.rsvp_status === 'confirmed'
                                        ? 'emerald'
                                        : ticket.rsvp_status === 'declined'
                                        ? 'crimson'
                                        : 'amber'
                                }
                            >
                                RSVP:{' '}
                                {ticket.rsvp_status === 'confirmed'
                                    ? 'Hadir'
                                    : ticket.rsvp_status === 'declined'
                                    ? 'Berhalangan'
                                    : 'Menunggu Konfirmasi'}
                            </Badge>
                        )}
                    </div>
                </div>

                {/* Perforated Divider + QR Stub */}
                <div className="relative flex flex-col items-center justify-center border-t border-dashed border-[#D8D4CA] bg-[#FAF9F7] px-6 py-6 md:w-64 md:border-l md:border-t-0">
                    {/* Ticket Notches */}
                    <span
                        aria-hidden="true"
                        className="hidden md:block absolute -left-3 -top-3 h-6 w-6 rounded-full border border-[#DDD8CE] bg-[#F8F7F4]"
                    />
                    <span
                        aria-hidden="true"
                        className="hidden md:block absolute -left-3 -bottom-3 h-6 w-6 rounded-full border border-[#DDD8CE] bg-[#F8F7F4]"
                    />

                    <div className="rounded-xl border border-[#E6E3DC] bg-white p-3.5">
                        <QRCodeSVG
                            value={qrValue}
                            size={156}
                            level="M"
                            bgColor="#FFFFFF"
                            fgColor="#141413"
                        />
                    </div>
                    <p className="mt-3 text-[11px] font-medium uppercase tracking-wider text-[#5C5A55]">
                        Kode Akses QR
                    </p>
                    <p className="mt-0.5 font-mono text-sm font-semibold tracking-wide text-[#141413]">
                        {ticket.code}
                    </p>
                    <p className="mt-2 text-center text-xs text-[#5C5A55]">
                        Tunjukkan kode ini kepada petugas di meja registrasi.
                    </p>
                </div>
            </div>
        </div>
    );
}
