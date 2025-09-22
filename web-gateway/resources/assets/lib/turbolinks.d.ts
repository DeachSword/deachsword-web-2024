declare module 'turbolinks' {
    interface Controller {
        advanceHistory(url: string): void;
        currentVisit?: Visit;
        replaceHistory(url: string): void;
    }
    
    interface TurbolinksAction {
      action: 'advance' | 'replace' | 'restore';
    }

    interface Location {
        absoluteURL: string;
    }

    interface Visit {
        location: Location;
        redirectedToLocation?: Location;
    }

    export default interface TurbolinksStatic {
      clearCache(): void;
      controller: Controller;
      setProgressBarDelay(delayInMilliseconds: number): void;
      supported: boolean;
      uuid(): string;
      visit(location: string, options?: TurbolinksAction): void;
    }
}