import { createDecipheriv } from 'crypto';
import { decode } from "@msgpack/msgpack";

interface DsCommonError {
    code: number;
    reason: string;
}

interface DsEncData<T> {
    code: number;
    message: string;
    result: T;
    errors?: DsCommonError[]
}

export { DsEncData }

export default class DsEnc {
    private _key: Buffer;

    constructor(key_buf: number[]) {
        this._key = Buffer.from(key_buf);
    }
    toHexString(byteArray: Buffer) {
        return Array.from(byteArray, function (byte) {
            return ('0' + (byte & 0xFF).toString(16)).slice(-2);
        }).join('')
    }

    decrypt<T>(b64s: string): DsEncData<T> {
        const buff = Buffer.from(b64s, 'base64');
        const key = Buffer.from(this._key);
        const iv = Buffer.from(buff.slice(0, 16));
        const decipher = createDecipheriv('aes-128-cbc', key, iv);
        const deciphered = Buffer.concat([
            decipher.update(buff.slice(16)), decipher.final()]);
        return <DsEncData<T>>decode(Buffer.from(deciphered));
    }
}