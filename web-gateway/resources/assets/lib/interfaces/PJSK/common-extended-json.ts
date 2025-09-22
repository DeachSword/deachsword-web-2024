
interface CommonExtendedJson {
    common: PJSKCommon
    i18n: { [key: string]: string };
    end_point: { [key: string]: string };
    config?: { [key: string]: string };
}

export { CommonExtendedJson }