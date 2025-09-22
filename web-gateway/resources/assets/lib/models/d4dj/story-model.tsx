import { Story } from "interfaces/d4dj/story-data";
import DsEnc from "utils/ds-enc";

enum StoryCategory {
    Unit = 1,
    Event = 2,
    Card = 3,
    LiveResult = 4,
    Map = 5,
    Character = 6,
	Growth = 7,
    Tutorial = 9
}

export default class StoryModel {
    private _KEY = [83, 56, 25, 41, 99, 11, 24, 85, 76, 21, 53, 58, 34, 47, 41, 91];
    private _VALUES: Story;

    constructor(enc_data: string, private category: StoryCategory, private story_id: number) {
        let encUtil = new DsEnc(this.LegyKey);
        this._VALUES = encUtil.decrypt<Story>(enc_data).result;
    }

    get LegyKey(){
        let key = Array.from(this._KEY);
        key[this.category] = this.story_id;
        return key;
    }

    get Story(){
        return this._VALUES;
    }
}

export { StoryCategory }