
interface ApiResp<T> {
    code: number;
    message: string;
    result: T;
}