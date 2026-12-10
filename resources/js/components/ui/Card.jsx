import { cn } from '../../lib/utils';

export function Card({ children, className, ...props }) {
    return (
        <div
            className={cn(
                'rounded-xl border border-[#E6E3DC] bg-white',
                className
            )}
            {...props}
        >
            {children}
        </div>
    );
}

export function CardHeader({ children, className }) {
    return (
        <div className={cn('border-b border-[#EFECE6] px-5 py-4 sm:px-6', className)}>
            {children}
        </div>
    );
}

export function CardBody({ children, className }) {
    return (
        <div className={cn('p-5 sm:p-6', className)}>
            {children}
        </div>
    );
}
