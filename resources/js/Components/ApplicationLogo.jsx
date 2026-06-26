export default function ApplicationLogo({ variant = 'full', className = '', alt = 'AstraCampus', ...props }) {
    const isMark = variant === 'mark';

    return (
        <img
            {...props}
            src="/images/astracampus-logo.png"
            alt={alt}
            className={`${isMark ? 'scale-[2.55] origin-[50%_37%]' : 'object-contain'} ${className}`}
            loading="lazy"
        />
    );
}
