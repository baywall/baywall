import { useIsPostPasswordProtected } from '../../../../shared/lib/wp/useIsPostPasswordProtected';
import { PostPasswordNotificationProps } from './PostPasswordNotification';

export const usePostPasswordNotificationProps = (): PostPasswordNotificationProps => {
	return {
		isPasswordProtected: useIsPostPasswordProtected(),
	};
};
