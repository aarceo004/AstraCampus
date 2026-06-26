export default function PrimaryButton({
    className = '',
    disabled,
    children,
    ...props
}) {
    return (
        <button
            {...props}
            className={
                `inline-flex min-h-10 items-center justify-center rounded-md border border-transparent bg-[#1d4f91] px-4 py-2 text-xs font-semibold uppercase tracking-wide text-white shadow-sm transition duration-150 ease-in-out hover:bg-[#163d70] focus:bg-[#163d70] focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 active:bg-[#0f2f57] ${
                    disabled && 'opacity-25'
                } ` + className
            }
            disabled={disabled}
        >
            {children}
        </button>
    );
}
