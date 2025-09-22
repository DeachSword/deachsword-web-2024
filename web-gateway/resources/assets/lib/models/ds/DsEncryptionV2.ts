
import { ApplicationUtility } from "utils/common";
import { DsEncData } from "utils/ds-enc";
import { createCipheriv, createDecipheriv } from "crypto";
import { encode, decode } from "@msgpack/msgpack";

export default class DsEncryptionV2 {
    private encryptKey: string | null = null;
    private _encryptedKey: string | null = null;
    private X_DSE: number = 0x1;
    private IV = new Uint8Array([53, 9, 22, 34, 56, 245, 255, 123, 128, 18, 123, 158, 251, 5, 19, 51]);

    constructor(callback: Function) {
        this['encryptKey'] && this['_encryptedKey'] || (this['encryptKey'] = ApplicationUtility['newBuff'](16)),
            this['setPubKey'](this['encryptKey']).then((key) => {
                this['_encryptedKey'] = this['SharedPrefix'] + Buffer['from'](key)['toString']('base64'); callback();
            }).catch(err => {
                console.log(err);
            })
    }

    private async setPubKey(j: string) {
        var buf = new ArrayBuffer(j['length']);
        var bufView = new Uint8Array(buf);
        for (let i = 0, strLen = j['length']; i < strLen; i++) {
            bufView[i] = j['charCodeAt'](i);
        }
        var key = await window['crypto']['subtle']['importKey'](
            "spki", this['getPem'](),
            {
                name: "RSA-OAEP",
                hash: { name: "SHA-1" },
            },
            false,
            ["encrypt"]);
        const enc = await crypto.subtle.encrypt(
            {
                name: "RSA-OAEP"
            },
            key,
            buf
        );
        return enc;
    }

    private getPem() {
        var pem = 'MIIBIjANBgkqhkiG9w0BAQEFAAOCAQ8AMIIBCgKCAQEAtqTDyYgtv5R3Iq48d0dJ\nMmcASt5JdDQLlB6iqzEKOK6QeFY9OLdmFqMpMBVYvROxf4k1QjX4fsDvSJDtjPB4\nK3oibVFrmWCdyzhJ1Y1ElSYfbahSmgJOZmp4BT3fWwGX8zV0DoSq1qh4I4K6ES8p\nbQ1BB5p1Q5YBg4PYWWLWa9nJvH6YDWZB+yOjmT3zSjA3wxfw/D0fH4Aib3lUFiWb\n7yKcCWU78N1Z3qXGl3AfAAqY+cUZrEnT49iIBQL+YGmd1yDb7+DGQszGWYsfg+ls\nwHDdjBznjrB82bzYHAmFeYiUUuW6pYw+FBrEd8ltX9SGn269V7u8VgcTDPpZ+MPA\nTQIDAQAB';
        var lines = pem.split('\n');
        var encoded = '';
        for(var i = 0;i < lines.length;i++){
          if (lines[i]['trim']().length > 0 &&
              lines[i].indexOf('-BEGIN RSA PRIVATE KEY-') < 0 && 
              lines[i].indexOf('-BEGIN RSA PUBLIC KEY-') < 0 &&
              lines[i].indexOf('-BEGIN PUBLIC KEY-') < 0 &&
              lines[i].indexOf('-END PUBLIC KEY-') < 0 &&
              lines[i].indexOf('-END RSA PRIVATE KEY-') < 0 &&
              lines[i].indexOf('-END RSA PUBLIC KEY-') < 0) {
            encoded += lines[i].trim();
          }
        }
        var binary_string = window['atob'](encoded);
        return this['str2ab'](binary_string);
    }

    private get SharedPrefix() { return "0519" }

    private str2ab(str: string) {
        const buf = new ArrayBuffer(str['length']);
        const bufView = new Uint8Array(buf);
        for (let i = 0, strLen = str['length']; i < strLen; i++) {
            bufView[i] = str['charCodeAt'](i);
        }
        return buf;
    }

    public get GetX_DSE() { return this.X_DSE.toString() }

    public get GetX_DSCS() { return this._encryptedKey!.toString() }

    public Encode(data: any) {
        const buff = Buffer.from(encode(data));
        const key = Buffer.from(this.encryptKey!, 'ascii');
        const iv = Buffer.from(this.IV);
        
        const cipher = createCipheriv('aes-128-cbc', key, iv);
        const ciphered = Buffer.concat([
            cipher.update(buff), cipher.final()]);
        return ciphered;
    }

    public Decode<T>(data: ArrayBuffer) {
        const buff = Buffer.from(data);
        const key = Buffer.from(this.encryptKey!, 'ascii');
        const iv = Buffer.from(this.IV);
        
        const decipher = createDecipheriv('aes-128-cbc', key, iv);
        const deciphered = Buffer.concat([
            decipher.update(buff),decipher.final()]);
        return <DsEncData<T>>decode(deciphered);
        // return <DsEncData<T>>JSON.parse(unpack);
    }
}