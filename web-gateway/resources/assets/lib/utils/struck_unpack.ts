const spliter=/(?<!\\)\x01/g;
const spliter_list=/(?<!\\),/g;
const unpackValWithKey=(v1: string,v2: string[]) => {
    const vs=unpackVal4Decode(v1);
    const data: any={}
    for(let index=0; index<v2.length&&index<vs.length; index++) {
        if(v2.length>=index) {
            data[v2[index]]=unpackValWithSVal(vs[index])
        }
    }
    return data
}
const unpackValWithSVal=(v1: string) => {
    const vt=v1.charAt(0);
    const vd=v1.slice(1);
    switch(vt) {
        case "s":
            return vd
        case "i":
            var num: number=+vd;
            return num
        case "b":
            switch(vd) {
                case "T":
                    return true
            }
            return false;
        case "l":
            let vt2=vd.charAt(0);
            let list: string[]=[];
            if(vt2=="s") {
                list=unpackVal4DecodeByList(vd.slice(1))
                let c=Number(list[0]),sk=list[1],sv=list.splice(2);
                let l=unpackStruckData({
                    sk: unpackSpliter(unpackSpliterByList(sk)),
                    sv: c>0? sv.map((item) => {
                        return unpackSpliter(unpackSpliterByList(item));
                    }):unpackSpliter(unpackSpliterByList(sv[0]))
                })
                return l;
            }
            if(vd.length>0) {
                list=unpackVal4DecodeByList(vd).map((item) => {
                    return unpackValWithSVal(unpackSpliterByList(item));
                })
            };
            return list;
        case "v":
            if(vd=='Nil') return null;
            return vd;
        default:
            break;
    }
    return null
}
const unpackSpliter=(v: string) => v.replace(/\\\x01/g,"\x01");
const unpackSpliterByList=(v: string) => v.replace(/\\,/g,",");
const unpackVal4Decode=(v: string) => v.split(spliter);
const unpackVal4DecodeByList=(v: string) => v.split(spliter_list);

interface TStruck<T> {
    sk: string
    sv: string[]|string
}

function unpackStruckData<T>(data: TStruck<T>): T|T[]|any {
    let sks=[];
    let out: T[]=[];
    if(data&&data.sk) {
        sks=data.sk.split(spliter);

        if(Array.isArray(data.sv)) {
            for(let index=0; index<data.sv.length; index++) {
                const _out=data.sv[index];
                const out_data: T=unpackValWithKey(_out,sks)
                out.push(out_data)
            }
        } else {
            return unpackValWithKey(data.sv,sks)
        }
    }
    return out
}

export { unpackValWithKey,unpackStruckData,TStruck };