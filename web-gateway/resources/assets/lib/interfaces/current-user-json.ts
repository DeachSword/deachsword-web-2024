
import { UserProfileData } from './comment-bundle-json';

interface CurrentUserJson extends UserProfileData {
  id: number;
  username: string;
  avatar_url: string|null;
  country_code: boolean;
  is_admin: boolean;
}


export default CurrentUserJson;