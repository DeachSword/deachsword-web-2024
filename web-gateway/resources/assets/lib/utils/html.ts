const defaultSuffixedNumberOptions={
    maximumFractionDigits: 1,
    minimumFractionDigits: 0,
    notation: 'compact',
} as const;
const defaultNumberFormatter=new Intl.NumberFormat('zh-tw');
const defaultSuffixedNumberFormatter=new Intl.NumberFormat('zh-tw',defaultSuffixedNumberOptions);

export function formatNumber(num: number,precision?: number,options?: Intl.NumberFormatOptions,locale?: string) {
    if(precision==null&&options==null&&locale==null) {
        return defaultNumberFormatter.format(num);
    }

    options??={};

    if(precision!=null) {
        options.minimumFractionDigits=precision;
        options.maximumFractionDigits=precision;
    }

    return num.toLocaleString(locale??'zh-tw',options);
}

export function formatNumberSuffixed(num?: number) {
    return num==null
        ? undefined
        :defaultSuffixedNumberFormatter.format(num);
}

export function stripTags(str: string) {
    return str.replace(/<[^>]*>/g,'');
}