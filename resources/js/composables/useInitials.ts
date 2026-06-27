export type NameParts = {
    lastname?: string;
    firstname?: string;
    middlename?: string;
    extension?: string;
};

export type UseInitialsReturn = {
    getInitials: (name: NameParts) => string;
    getFullName: (name: NameParts) => string;
};

function safeInitial(value?: string): string {
    return value?.trim()?.charAt(0)?.toUpperCase() || '';
}

export function getInitials(name: NameParts): string {
    const firstInitial = safeInitial(name.firstname);
    const middleInitial = safeInitial(name.middlename);
    const lastInitial = safeInitial(name.lastname);

    return `${firstInitial}${middleInitial}${lastInitial}`;
}

export function getFullName(name: NameParts): string {
    const firstname = name.firstname?.trim() || '';
    const middlename = name.middlename?.trim() || '';
    const lastname = name.lastname?.trim() || '';
    const extension = name.extension?.trim() || '';

    const middlePart = middlename ? ` ${middlename}` : '';

    if (!lastname && !firstname) return '';

    if (!extension) {
        return `${lastname}, ${firstname}${middlePart}`.trim();
    }
    return `${lastname} ${extension}., ${firstname}${middlePart}`.trim();
}

export function useInitials(): UseInitialsReturn {
    return {
        getInitials,
        getFullName,
    };
}