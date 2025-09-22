import { UserProfileData as UserJson } from 'interfaces/comment-bundle-json';
import { action, makeObservable, observable } from 'mobx';
import { tran4ds as trans } from 'utils/i18n';

export function normaliseUsername(username: string) {
  return username.trim().toLowerCase();
}

export function usernameSortAscending(x: UserJson | User , y: UserJson | User) {
  return x.display_name.localeCompare(y.display_name);
}

export default class User {
  @observable avatarUrl = '/images/layout/avatar-guest.png'; // TODO: move to a global config store?
  @observable countryCode = 'XX';
  @observable defaultGroup = '';
  @observable id: number;
  @observable isActive = false;
  @observable isBot = false;
  @observable isDeleted = false;
  @observable isOnline = false;
  @observable isSupporter = false;
  @observable lastVisit: string | null = null;
  @observable pmFriendsOnly = false;
  @observable profileColour = '';
  @observable display_name = '';

  constructor(id: number) {
    this.id = id;

    makeObservable(this);
  }

  is(user?: User | UserJson | null) {
    if (user == null) return false;
    return user.id === this.id;
  }

  /**
   * Compatibility so existing UserAvatar component can be used as-is.
   */
  toJson() {
    return {
      avatar_url: this.avatarUrl,
      country_code: this.countryCode,
      default_group: this.defaultGroup,
      id: this.id,
      is_active: this.isActive,
      is_bot: this.isBot,
      is_deleted: this.isDeleted,
      is_online: this.isOnline,
      is_supporter: this.isSupporter,
      last_visit: this.lastVisit,
      pm_friends_only: this.pmFriendsOnly,
      profile_colour: this.profileColour,
      display_name: this.display_name,
    };
  }

  @action
  updateWithJson(json: UserJson) {
    this.display_name = json.display_name;
  }
}

const deletedUser = new User(-1);
deletedUser.isDeleted = true;
deletedUser.display_name = trans('users.deleted');

const deletedUserJson = deletedUser.toJson();

export {
  deletedUser,
  deletedUserJson,
};