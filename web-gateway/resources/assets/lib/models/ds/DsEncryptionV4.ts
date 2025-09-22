export default class DsEncryptionV4 {

    static B = [132, 44, 78, 27, 93, 141, 9, 16, 21];

    constructor() {
    }

    public Decode<T>(eStr: string) {
        const data = Buffer.from(eStr, 'base64');
        var output = new Uint8Array(data.buffer, 4, data.length - 4);
        output.slice().forEach((bb, ii, dd) => {
            let G = (23 ^ dd.length) + 5 * ii + DsEncryptionV4.B[ii % DsEncryptionV4.B.length] & 255;
            output[ii] ^= G;
        });
        return JSON.parse(new TextDecoder().decode(output)) as T;
    }
}