import { useEffect, useMemo, useRef, useState } from 'react';

const productLabel = (product) =>
    product
        ? `${product.product_code} - ${product.product_name}`
        : '';

const productSearchText = (product) =>
    [
        product.product_code,
        product.barcode,
        product.product_name,
        product.uom,
    ]
        .filter(Boolean)
        .join(' ')
        .toLowerCase();

const stockText = (product) => {
    if (product.current_stock === null || product.current_stock === undefined) {
        return null;
    }

    return `Stock: ${Number(product.current_stock ?? 0).toFixed(2)} ${product.uom ?? ''}`;
};

export default function ProductSearchSelect({
    products = [],
    value,
    onChange,
    id,
    className = '',
    placeholder = 'Search code, barcode, or product',
}) {
    const wrapperRef = useRef(null);
    const inputRef = useRef(null);
    const [query, setQuery] = useState('');
    const [open, setOpen] = useState(false);
    const [highlightedIndex, setHighlightedIndex] = useState(0);
    const [dropdownStyle, setDropdownStyle] = useState({});

    const selectedProduct = useMemo(
        () => products.find((product) => String(product.id) === String(value)),
        [products, value],
    );

    const matches = useMemo(() => {
        const term = query.trim().toLowerCase();

        if (!term) {
            return products.slice(0, 20);
        }

        return products
            .filter((product) => productSearchText(product).includes(term))
            .slice(0, 20);
    }, [products, query]);

    useEffect(() => {
        if (!open) {
            setQuery(productLabel(selectedProduct));
        }
    }, [open, selectedProduct]);

    useEffect(() => {
        const closeOnOutsideClick = (event) => {
            if (!wrapperRef.current?.contains(event.target)) {
                setOpen(false);
            }
        };

        document.addEventListener('mousedown', closeOnOutsideClick);

        return () => document.removeEventListener('mousedown', closeOnOutsideClick);
    }, []);

    useEffect(() => {
        if (!open || !inputRef.current) {
            return undefined;
        }

        const positionDropdown = () => {
            const rect = inputRef.current.getBoundingClientRect();
            setDropdownStyle({
                left: `${rect.left}px`,
                top: `${rect.bottom + 4}px`,
                width: `${rect.width}px`,
            });
        };

        positionDropdown();
        window.addEventListener('resize', positionDropdown);
        window.addEventListener('scroll', positionDropdown, true);

        return () => {
            window.removeEventListener('resize', positionDropdown);
            window.removeEventListener('scroll', positionDropdown, true);
        };
    }, [open]);

    const chooseProduct = (product) => {
        onChange(product ? String(product.id) : '');
        setQuery(productLabel(product));
        setOpen(false);
    };

    const clearProduct = () => {
        onChange('');
        setQuery('');
        setOpen(true);
        inputRef.current?.focus();
    };

    const handleFocus = () => {
        setOpen(true);
        setHighlightedIndex(0);
        setQuery('');
    };

    const handleKeyDown = (event) => {
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            setOpen(true);
            setHighlightedIndex((index) => Math.min(index + 1, Math.max(matches.length - 1, 0)));
        }

        if (event.key === 'ArrowUp') {
            event.preventDefault();
            setHighlightedIndex((index) => Math.max(index - 1, 0));
        }

        if (event.key === 'Enter' && open) {
            event.preventDefault();
            if (matches[highlightedIndex]) {
                chooseProduct(matches[highlightedIndex]);
            }
        }

        if (event.key === 'Escape') {
            setOpen(false);
        }
    };

    return (
        <div ref={wrapperRef} className={`relative ${className}`}>
            <input
                id={id}
                ref={inputRef}
                type="text"
                value={query}
                onFocus={handleFocus}
                onChange={(event) => {
                    setQuery(event.target.value);
                    setOpen(true);
                    setHighlightedIndex(0);
                }}
                onKeyDown={handleKeyDown}
                placeholder={placeholder}
                autoComplete="off"
                className="block w-full rounded-md border-gray-300 pr-10 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
            />
            {value && (
                <button
                    type="button"
                    onClick={clearProduct}
                    className="absolute right-2 top-1/2 -translate-y-1/2 rounded px-2 text-sm font-semibold text-gray-400 hover:text-gray-700"
                    aria-label="Clear selected product"
                >
                    x
                </button>
            )}

            {open && (
                <div
                    style={dropdownStyle}
                    className="fixed z-50 max-h-72 overflow-y-auto rounded-md border border-gray-200 bg-white shadow-lg"
                >
                    {matches.length === 0 && (
                        <div className="px-3 py-3 text-sm text-gray-500">No products found.</div>
                    )}

                    {matches.map((product, index) => (
                        <button
                            key={product.id}
                            type="button"
                            onMouseDown={(event) => event.preventDefault()}
                            onClick={() => chooseProduct(product)}
                            className={
                                'block w-full px-3 py-2 text-left text-sm transition ' +
                                (index === highlightedIndex
                                    ? 'bg-blue-50 text-blue-900'
                                    : 'text-gray-700 hover:bg-gray-50')
                            }
                        >
                            <span className="block font-semibold">{product.product_code} - {product.product_name}</span>
                            <span className="mt-0.5 block text-xs text-gray-500">
                                {[product.barcode || 'No barcode', stockText(product)].filter(Boolean).join(' | ')}
                            </span>
                        </button>
                    ))}
                </div>
            )}
        </div>
    );
}
