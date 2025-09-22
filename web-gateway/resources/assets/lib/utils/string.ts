export function presence(value?: string | null) {
    return present(value) ? value : null;
}

export function present(value?: string | null) {
    return value != null && value !== '';
}