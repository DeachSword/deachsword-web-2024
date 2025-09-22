
interface CommonExtendedJson {
    common: D4DJCommon
    i18n: { [key: string]: string };
    end_point: { [key: string]: string }
}

interface CommonWithEncV4ExtendedJson {
    common: D4DJCommon
    i18n: { [key: string]: string };
    ev4: string;
    end_point: { [key: string]: string }
}

export { CommonExtendedJson, CommonWithEncV4ExtendedJson }