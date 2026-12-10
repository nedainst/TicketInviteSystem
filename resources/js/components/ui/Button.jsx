import { cn } from '../../lib/utils';

const VARIANTS = {
    primary: 'bg-[#0F5132] text-white hover:bg-[#0B3D26] border border-[#0F5132] focus-visible:ring-[#0F5132]/30',
    secondary: 'bg-[#F1EFEA] text-[#141413] hover:bg-[#E6E3DC] border border-[#E6E3DC] focus-visible:ring-[#141413]/20',
    outline: 'bg-white text-[#141413] hover:bg-[#F8F7F4] border border-[#D8D4CA] focus-visible:ring-[#0F5132]/25',
    ghost: 'bg-transparent text-[#5C5A55] hover:text-[#141413] hover:bg-[#F1EFEA] border border-transparent focus-visible:ring-[#141413]/20',
    danger: 'bg-[#B91C1C] text-white hover:bg-[#991B1B] border border-[#B91C1C] focus-visible:ring-[#B91C1C]/30',
    dangerOutline: 'bg-white text-[#B91C1C] hover:bg-[#FEF2F2] border border-[#FECACA] focus-visible:ring-[#B91C1C]/25',
};

const SIZES = {
    sm: 'min-h-[38px] px-3 py-1.5 text-xs font-medium rounded-lg gap-1.5',
    md: 'min-h-[44px] px-4 py-2 text-sm font-medium rounded-lg gap-2',
    lg: 'min-h-[48px] px-6 py-2.5 text-sm font-semibold rounded-lg gap-2',
};

export function Button({
    children,
    variant = 'primary',
    size = 'md',
    className,
    type = 'button',
    disabled = false,
    ...props
}) {
    return (
        <button
            type={type}
            disabled={disabled}
            className={cn(
                'inline-flex items-center justify-center whitespace-nowrap transition-colors duration-150 focus-visible:outline-none focus-visible:ring-3 disabled:opacity-50 disabled:cursor-not-allowed',
                VARIANTS[variant] || VARIANTS.primary,
                SIZES[size] || SIZES.md,
                className
            )}
            {...props}
        >
            {children}
        </button>
    );
}
