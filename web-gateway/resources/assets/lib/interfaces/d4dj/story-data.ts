interface StoryMessage {
    sender: string;
    lines: string[]
}

interface Story {
    title: string | null;
    scene: string | null;
    charas: {[key: string]: string},
    msgs: StoryMessage[],
}

export { Story };