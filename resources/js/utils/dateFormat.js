const dateFormatter = new Intl.DateTimeFormat(undefined, {
    month: 'short',
    day: '2-digit',
    year: 'numeric',
});

const dateTimeFormatter = new Intl.DateTimeFormat(undefined, {
    month: 'short',
    day: '2-digit',
    year: 'numeric',
    hour: 'numeric',
    minute: '2-digit',
});

const parseDateParts = (value) => {
    const match = String(value).match(/^(\d{4})-(\d{2})-(\d{2})/);

    if (!match) {
        return null;
    }

    return new Date(Number(match[1]), Number(match[2]) - 1, Number(match[3]));
};

export const formatDate = (value) => {
    if (!value) {
        return '-';
    }

    const date = parseDateParts(value);

    if (!date || Number.isNaN(date.getTime())) {
        return value;
    }

    return dateFormatter.format(date);
};

export const formatDateTime = (value) => {
    if (!value) {
        return '-';
    }

    const hasTime = String(value).includes('T') || /\d{2}:\d{2}/.test(String(value));
    const date = hasTime ? new Date(value) : parseDateParts(value);

    if (!date || Number.isNaN(date.getTime())) {
        return value;
    }

    return hasTime ? dateTimeFormatter.format(date) : dateFormatter.format(date);
};
