export function parseJson<T>(id: string): T {
    const json = parseJsonNullable<T>(id);
    if (json == null) {
        throw new Error(`script element ${id} is missing or contains nullish value.`);
    }

    return json;
}

export function parseJsonNullable<T>(id: string, remove = false): T | undefined {
    const element = window.newBody?.querySelector(`#${id}`);
    if (!(element instanceof HTMLScriptElement)) return undefined;
    const json = JSON.parse(element.text) as T;

    if (remove) {
        element.remove();
    }

    return json;
}
