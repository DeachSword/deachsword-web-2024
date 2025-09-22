import moment from "moment"

let d4Region: string="tw";
export const d4Time=(ts: number) => {
    return moment.unix(ts).utcOffset(d4Region=='en'? -8:0)
}
export const setD4Region=(nr: string) => {
    d4Region=nr;
}