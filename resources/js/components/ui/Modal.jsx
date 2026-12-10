import { useEffect } from 'react';
import { X } from '@phosphor-icons/react';
import { cn } from '../../lib/utils';

export function Modal({ open, onClose, title, subtitle, children, size = 'md' }) {
    useEffect(() => {
        if (!open) return;
        const onKeyDown = (e) => {
            if (e.key === 'Escape') onClose?.();
        };
        document.addEventListener('keydown', onKeyDown);
        document.body.style.overflow = 'hidden';
        return () => {
            document.removeEventListener('keydown', onKeyDown);
            document.body.style.overflow = '';
        };
    }, [open, onClose]);

    if (!open) return null;

    const widths = {
        sm: 'max-w-md',
        md: 'max-w-xl',
        lg: 'max-w-2xl',
    };

    return (
        <div
            className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#141413]/45"
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-title"
            onClick={(e) => {
                if (e.target === e.currentTarget) onClose?.();
            }}
        >
            <div
                className={cn(
                    'w-full rounded-xl border border-[#E6E3DC] bg-white shadow-xl max-h-[90vh] flex flex-col overflow-hidden',
                    widths[size] || widths.md
                )}
            >
                <div className="flex items-start justify-between gap-4 border-b border-[#EFECE6] px-6 py-4">
                    <div>
                        <h2 id="modal-title" className="text-base font-semibold text-[#141413]">
                            {title}
                        </h2>
                        {subtitle && <p className="mt-0.5 text-xs text-[#5C5A55]">{subtitle}</p>}
                    </div>
                    <button
                        type="button"
                        onClick={onClose}
                        aria-label="Tutup dialog"
                        className="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-[#5C5A55] hover:bg-[#F1EFEA] hover:text-[#141413] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F5132]"
                    >
                        <X size={18} weight="bold" />
                    </button>
                </div>
                <div className="overflow-y-auto px-6 py-5">{children}</div>
            </div>
        </div>
    );
}
