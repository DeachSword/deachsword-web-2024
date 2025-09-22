import { createDecipheriv } from "crypto";
import { byte2int } from "utils/byter";
import { sharedKey } from "curve25519-js";
import { sha256 } from "js-sha256";

export default class DsEncryptionV3 {

    constructor(private encField: string, private encFrom: string, private encClass: string, private selfKey: Buffer) {
    }

    public Decode<T>(chunk: string[]) {
        const salt = Buffer.from(chunk[0], 'base64');
        const encData = Buffer.from(chunk[1], 'base64');
        const sign = Buffer.from(chunk[2], 'base64');
        const senderKeyId = byte2int(Buffer.from(chunk[3], 'base64'));
        const receiverKeyId = byte2int(Buffer.from(chunk[4], 'base64'));
        const pubKey = Buffer.from(chunk[5], 'base64');

        const SharedKey = sharedKey(this.selfKey, pubKey);
        var hash = sha256.create();
        hash.update(SharedKey);
        hash.update(salt);
        hash.update("Key");
        const gcmKey = Buffer.from(hash.digest());
        const aad = Buffer.from(`${this.encField}_${this.encFrom}_${senderKeyId}_${receiverKeyId}_${this.encClass}`);

        const decipher = createDecipheriv('aes-256-gcm', gcmKey, sign);
        decipher.setAuthTag(encData.slice(-16));

        decipher.setAAD(aad);
        let output = Buffer.concat([
            decipher.update(encData.slice(0, -16)),
            decipher.final()
        ]);
        return output.toString();
    }
}