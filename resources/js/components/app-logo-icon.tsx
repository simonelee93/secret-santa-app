import { Gift } from 'lucide-react';
import type { ComponentProps } from 'react';

export default function AppLogoIcon(props: ComponentProps<typeof Gift>) {
    return <Gift aria-hidden="true" {...props} />;
}
