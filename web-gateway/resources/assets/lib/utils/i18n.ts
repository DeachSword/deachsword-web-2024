const locals: {[key: string]: string} = {};

const setI18n = (a: {[key: string]: string}) => {
    Object.keys(a).forEach(key => locals[key] = a[key]);
}

const tran4ds = (k: string, v?: {[key: string]: string | number}) => {
    if(k in locals){
        let r = locals[k];
        if(v){
            Object.keys(v).forEach(v1 => {
                const v2 = `:${v1}`;
                if(r.includes(v2)){
                    r = r.replace(v2, v[v1].toString());
                }
            })
        }
        return r;
    };
    return k;
}

export { setI18n, tran4ds };