import { autorun } from "mobx";
import { format, TimeFormat } from "./time-format";


type PlayState = 'loading' | 'playing' | 'paused';

const createMainPlayer = () => {
    const player = document.createElement('div');
    player.className = 'audio-player audio-player--main';
    return player;
};

const createPagePlayer = () => {
    const player = document.createElement('div');
    player.className = 'audio-player js-audio--player';
    player.innerHTML = `
      <button
      type="button"
      class="audio-player__button audio-player__button--play js-audio--play"
      ><span class="fa-fw play-button"></span></button>
      <div class="audio-player__bar audio-player__bar--progress js-audio--seek">
        <div class="audio-player__bar-current"></div>
      </div>
      <div class="audio-player__timestamps">
        <div class="audio-player__timestamp audio-player__timestamp--current"></div>
        <div class="audio-player__timestamp-separator">/</div>
        <div class="audio-player__timestamp audio-player__timestamp--total"></div>
      </div>
    `;

    return player;
};

export default class Main {
    private static readonly ignoredErrors = [
        'AbortError',
        'NotAllowedError',
        'NotSupportedError',
    ];

    audio = new Audio();
    private durationFormatted = "'0:00'";
    private state: PlayState = 'paused';
    private mainPlayer?: HTMLElement;
    private pagePlayer?: HTMLElement;
    private observer?: MutationObserver;
    private timeFormat: TimeFormat = 'minute_minimal';
    private url?: string;

    constructor() {
        this.audio.volume = 0.5;
        this.audio.addEventListener('pause', this.onPause);
        this.audio.addEventListener('playing', this.onPlaying);
        this.audio.addEventListener('ended', this.onEnded);

        $(document).on('click', '.js-audio--play', this.onClickPlay);
        $(document).on('turbolinks:load', this.onDocumentReady);
    }

    private onDocumentReady = () => {
        if (this.mainPlayer == null) {
            const mainPlayerPlaceholder = document.querySelector('.js-audio--main');

            if (mainPlayerPlaceholder == null) {
                console.debug('page is missing main player placeholder');
                return;
            }

            this.mainPlayer = createMainPlayer();
            mainPlayerPlaceholder.replaceWith(this.mainPlayer);

            // This requires currentUser and should only be run once so it's done in here.
            autorun(() => this.audio.muted = false);
            autorun(() => this.audio.volume = 0.5);
        }

        if (this.observer == null) {
            this.observer = new MutationObserver(this.observePage);
            this.observer.observe(document, { childList: true, subtree: true });
        }
        this.replaceAudioElems();
        this.reattachPagePlayer();
    };

    private observePage = (mutations: MutationRecord[]) => {
        this.ensurePagePlayerIsAttached();
        const audioElems: HTMLAudioElement[] = [];
        const newPlayers: HTMLElement[] = [];
        const findNewPlayers = this.pagePlayer == null;

        mutations.forEach((mutation) => {
            mutation.addedNodes.forEach((node) => {
                if (node instanceof HTMLElement) {
                    if (node instanceof HTMLAudioElement) {
                        audioElems.push(node);
                    } else {
                        audioElems.push(...node.querySelectorAll('audio'));
                    }

                    if (findNewPlayers) {
                        if (node.classList.contains('js-audio--player')) {
                            newPlayers.push(node);
                        } else {
                            for (const player of [...node.querySelectorAll('.js-audio--player')]) {
                                if (player instanceof HTMLElement) {
                                    newPlayers.push(player);
                                }
                            }
                        }
                    }
                }
            });
        });

        newPlayers.push(...this.replaceAudioElems(audioElems));
        this.reattachPagePlayer(newPlayers);
    };

    private updatePlayers = (func: (player: HTMLElement) => void) => {
        [this.mainPlayer, this.pagePlayer].forEach((player) => {
            if (player != null) {
                func(player);
            }
        });
    };

    private ensurePagePlayerIsAttached = () => {
        if (this.pagePlayer != null && !document.body.contains(this.pagePlayer)) {
            this.pagePlayer = undefined;
        }
    };

    private syncProgress = () => {
        if (this.audio.duration > 0) {
            const progress = this.audio.currentTime / this.audio.duration;
            const over50 = progress >= 0.5 ? '1' : '0';
            const progressFormatted = progress.toString();
            const currentTimeFormatted = this.audio.currentTime.toString();
            this.updatePlayers((player) => {
                player.style.setProperty('--current-time', currentTimeFormatted);
                player.style.setProperty('--progress', progressFormatted);
                player.dataset.audioOver50 = over50;
            });
        }

        if (!this.audio.paused) {
            requestAnimationFrame(this.syncProgress);
        }
    };

    private syncState = () => {
        this.updatePlayers((player) => {
            player.dataset.audioHasDuration = Number.isFinite(this.audio.duration) ? '1' : '0';
            player.dataset.audioState = this.state;
            player.style.setProperty('--duration', this.durationFormatted);
        });

        this.syncProgress();
    };

    private setTimeFormat = () => {
      if (this.audio.duration < 600) {
        this.timeFormat = 'minute_minimal';
      } else if (this.audio.duration < 3600) {
        this.timeFormat = 'minute';
      } else if (this.audio.duration < 36000) {
        this.timeFormat = 'hour_minimal';
      } else {
        this.timeFormat = 'hour';
      }
    };

    private stop = () => {
        this.audio.pause();
        this.audio.currentTime = 0;
        // manually trigger otherwise the player will have been changed when the event triggers
        this.onPause();
    };

    private onEnded = () => {
        this.stop();
    };

    private onPause = () => {
        this.setState('paused');
    };

    private onPlaying = () => {
        this.setTimeFormat();
        this.durationFormatted = format(this.audio.duration, this.timeFormat);
        this.setState('playing');
    };

    private reattachPagePlayer = (elems?: Element[]) => {
        this.ensurePagePlayerIsAttached();

        if (this.url != null && this.pagePlayer == null) {
            if (elems == null) {
                elems = [...document.querySelectorAll('.js-audio--player')];
            }

            for (const elem of elems) {
                if (elem instanceof HTMLElement && elem.dataset.audioUrl === this.url) {
                    this.pagePlayer = elem;
                    this.syncState();
                    break;
                }
            }
        }
    };

    private replaceAudioElem = (elem: HTMLAudioElement) => {
        const src = ds.presence(elem.src) ?? ds.presence(elem.querySelector('source')?.src);

        if (src == null) {
            throw new Error('audio element is missing src');
        }

        const player = createPagePlayer();
        player.dataset.audioUrl = src;
        player.dataset.audioState = 'paused';

        elem.replaceWith(player);

        return player;
    };

    private replaceAudioElems = (elems?: HTMLAudioElement[]) => {
        if (elems == null) {
            elems = [...document.querySelectorAll('audio')];
        }

        return elems.map(this.replaceAudioElem);
    };

    private setState = (state: PlayState) => {
        this.state = state;
        this.syncState();
    };

    private findPlayer(elem: HTMLElement) {
        const player = (this.mainPlayer?.contains(elem) ?? false) ? this.pagePlayer : elem.closest('.js-audio--player');

        if (player instanceof HTMLElement) {
            return player;
        }
    }

    private togglePlay = () => {
        if (this.url == null) {
            return;
        }

        if (this.audio.paused) {
            void this.audio.play();
        } else {
            this.audio.pause();
        }
    };

    private setTime = (t: number) => {
        this.audio.currentTime = t;
        this.syncProgress();
    };

    private load = (player: HTMLElement) => {
        const url = player.dataset.audioUrl;

        if (url == null) {
            throw new Error('Player is missing url');
        }

        if (!this.audio.paused) {
            this.stop();
        }

        this.setTime(0);
        this.pagePlayer = player;

        this.url = url;
        this.audio.setAttribute('src', url);
        this.audio.currentTime = 0;
        this.setState('loading');
        const promise = this.audio.play();
        // old api returns undefined
        promise?.catch((error: { name: string }) => {
            if (Main.ignoredErrors.includes(error.name)) {
                console.debug('playback failed:', error.name);
                this.stop();
                return;
            }
            throw error;
        });
    };

    private onClickPlay = (e: JQuery.ClickEvent<Document, unknown, HTMLElement, HTMLElement>) => {
        e.preventDefault();
        
        const pagePlayer = this.findPlayer(e.currentTarget);

        if (pagePlayer == null) {
            throw new Error('couldn\'t find pagePlayer of the play button');
        }

        if (pagePlayer === this.pagePlayer) {
            this.togglePlay();
        } else {
            this.load(pagePlayer);
        }
    };
}