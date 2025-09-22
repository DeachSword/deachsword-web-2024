
interface CommonSettings {

}

interface CommonExtendedJson {
    common: CommonSettings
    i18n: { [key: string]: string };
    end_point: { [key: string]: string }
}

interface CommonWithMstExtendedJson extends CommonExtendedJson {
    version_info: { [key: string]: string }
}

export { CommonExtendedJson, CommonWithMstExtendedJson }