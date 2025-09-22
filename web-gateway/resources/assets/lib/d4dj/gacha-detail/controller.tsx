import { GachaCard, GachaExecResp } from "interfaces/d4dj/api-resp";
import { GachaDetailExtendedJson, GachaDrawOption } from "interfaces/d4dj/gacha-detail-extended-json";
import { action, computed, makeObservable, observable, runInAction } from "mobx";
import { aroute, onXhrError } from "utils/ajax";
import { setI18n, tran4ds } from "utils/i18n";
import { parseJson } from "utils/json";

import Chart from 'chart.js/auto';
import ChartDataLabels from 'chartjs-plugin-datalabels';
Chart.register(ChartDataLabels);

const GachaRarityBgColors: { [key: string]: string } = {
    2: 'hsl(0, 0%, 19%)',
    3: 'hsl(190, 81%, 55%)',
    4: 'hsl(55, 100%, 50%)',
    sp: 'hsl(0, 100%, 50%)'
}

interface DrawInfo {
    cards: GachaCard[];
    amounts: { [key: number]: number }
}

interface State {
    draw_info: DrawInfo;
    settings: GachaDetailExtendedJson
}

export default class Controller {
    @observable state: State;
    @observable private execXhr: JQuery.jqXHR<ApiResp<GachaExecResp>> | null = null;
    gachaDrawChart: Chart | null = null;
    gachaDrawPickUpChart: Chart | null = null;

    constructor(private container: HTMLElement, private newBody: HTMLElement) {
        let state: State | null = null;
        try {
            state = JSON.parse(this.container.dataset.state ?? 'null') as (State | null);
        } catch {
            // Do nothing if failed parsing.
        }

        if (state == null) {
            const _settings = parseJson<GachaDetailExtendedJson>('json-gacha-detail');

            state = {
                draw_info: {
                    cards: [],
                    amounts: {}
                },
                settings: _settings
            };
        }
        setI18n(state.settings.i18n)

        this.state = state;
        makeObservable(this);

        $(document).on('turbolinks:before-cache', this.saveState);
    }

    @computed
    get GachaDrawOpts() {
        let opts: GachaDrawOption[] = [];
        this.state.settings.gacha_data.draw_opt.forEach((v) => {
            opts.push(v);
        });
        return opts;
    }

    @computed
    get GachaExecUrl() {
        return aroute(this.state.settings.end_point, 'api.gacha.exec', {
            gachaId: this.state.settings.gacha_data.id
        });
    }

    @computed
    get CanGachaExec() {
        return this.execXhr == null;
    }

    @computed
    get DrawRatiryCounts() {
        let c: { [key: number]: number } = {};
        this.state.draw_info.cards.map((card) => {
            if (!(card.rarity in c)) {
                c[card.rarity] = 0;
            }
            c[card.rarity]++;
        })
        return c;
    }

    @computed
    get DrawCount() {
        return this.state.draw_info.cards.length;
    }

    @computed
    get DrawPickUpCount() {
        let c = 0;
        this.state.draw_info.cards.map((card) => {
            if (card.is_pickup) {
                c++;
            }
        })
        return c;
    }

    GetStockNameById(id: number) {
        return Object.entries(this.state.settings.stock_data).map(([k, v]) => {
            if (id === v.id) {
                return v.name;
            }
        });
    }

    @action
    readonly exec = (count: number, stock_id: number, amount: number) => {
        this.execXhr = $.ajax(this.GachaExecUrl, {
            data: {
                count: count
            },
            method: 'POST',
        });
        this.execXhr.fail(onXhrError).always(action(() => {
            this.execXhr = null;
        }))
            .done((resp) => runInAction(() => {
                this.state.draw_info.cards = this.state.draw_info.cards.concat(resp.result.result.cards);
                const grdiv = $('.gacha-draw-res');
                const grdiv_all = $('.gacha-draw-res_all');
                grdiv.html('');
                resp.result.result.cards.forEach((gc) => {
                    grdiv.append('<div class="col">' + resp.result.result.cardHtml[gc.id] + '</div>');
                    grdiv_all.append('<div class="col">' + resp.result.result.cardHtml[gc.id] + '</div>');
                })
                new window.LazyLoad({}) // load imgs
                var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
                tooltipTriggerList.map(function (tooltipTriggerEl: any) {
                    return new bootstrap.Tooltip(tooltipTriggerEl)
                })

                if (!(stock_id in this.state.draw_info.amounts)) {
                    this.state.draw_info.amounts[stock_id] = 0;
                }

                this.state.draw_info.amounts[stock_id] += amount
                this.GachaDawnChart();
            }))
            .always(() => {
                gtag('event', 'GACHA EXEC', {
                    'event_category': 'D4DJ',
                    'event_label': this.state.settings.gacha_data.id,
                    'value': 1
                });
            });
    };

    readonly GachaDawnChart = () => {
        const ctx = this.newBody.querySelector('.gacha-draw-charts') as HTMLCanvasElement;
        const ctx2 = this.newBody.querySelector('.gacha-draw-charts_pickup') as HTMLCanvasElement;
        let d_datas: number[] = [];
        let d_bgc: string[] = [];
        let d_labels: string[] = Object.entries(this.DrawRatiryCounts).map((d) => {
            const r = Number(d[0]) == 7 ? 'sp' : d[0];
            d_datas.push(d[1]); // ok?
            d_bgc.push(GachaRarityBgColors[r]);
            return tran4ds(`card_filter-tool_filter_rarity-${r}`);
        })
        let d2_labels: string[] = [
            tran4ds(`gacha-detail_draw-labels_is-not-pickup`),
            tran4ds(`gacha-detail_draw-labels_is-pickup`),
        ]
        let d2_datas: number[] = [
            this.DrawCount - this.DrawPickUpCount,
            this.DrawPickUpCount
        ];
        let d2_bgc: string[] = [
            'hsl(0, 0%, 47%)',
            'hsl(0, 80%, 50%)'
        ];

        if (this.gachaDrawChart == null) {
            this.gachaDrawChart = new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: d_labels,
                    datasets: [{
                        data: d_datas,
                        backgroundColor: d_bgc,
                        hoverOffset: 5,
                        datalabels: {
                            anchor: 'end'
                        }
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        title: {
                            display: true,
                            text: tran4ds(`gacha-detail_draw-chart_globals-title`)
                        },
                        datalabels: {
                            borderColor: 'white',
                            borderRadius: 25,
                            borderWidth: 2,
                            color: 'white',
                            font: {
                                weight: 'bold'
                            },
                            padding: 2,
                            formatter: (v) => {
                                v = Number(v);
                                return (v / this.DrawCount * 100).toFixed(2) + "%";
                            }
                        }
                    },
                    layout: {
                        padding: 20
                    }
                }
            });
        } else {
            this.gachaDrawChart.data.labels = d_labels;
            this.gachaDrawChart.data.datasets.forEach((dataset) => {
                dataset.data = d_datas;
                dataset.backgroundColor = d_bgc;
            });

            this.gachaDrawChart.update();
        }

        if (this.gachaDrawPickUpChart == null) {
            this.gachaDrawPickUpChart = new Chart(ctx2, {
                type: 'doughnut',
                data: {
                    labels: d2_labels,
                    datasets: [{
                        data: d2_datas,
                        backgroundColor: d2_bgc,
                        hoverOffset: 5,
                        datalabels: {
                            anchor: 'end'
                        }
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        title: {
                            display: true,
                            text: tran4ds(`gacha-detail_draw-chart_pickup-title`)
                        },
                        datalabels: {
                            borderColor: 'white',
                            borderRadius: 25,
                            borderWidth: 2,
                            color: 'white',
                            font: {
                                weight: 'bold'
                            },
                            padding: 2,
                            formatter: (v) => {
                                v = Number(v);
                                return (v / this.DrawCount * 100).toFixed(2) + "%";
                            }
                        }
                    },
                    layout: {
                        padding: 20
                    }
                }
            });
        } else {
            this.gachaDrawPickUpChart.data.labels = d2_labels;
            this.gachaDrawPickUpChart.data.datasets.forEach((dataset) => {
                dataset.data = d2_datas;
                dataset.backgroundColor = d2_bgc;
            });

            this.gachaDrawPickUpChart.update();
        }
    }

    private readonly saveState = () => {
        this.container.dataset.state = JSON.stringify(this.state);
    };
}