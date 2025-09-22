
export function byte2int(bs: Buffer) {
    let e = 0;
    for (let index = 0; index < bs.length; index++) {
        e = 256 * e + bs[index];
    }
    return e;
}