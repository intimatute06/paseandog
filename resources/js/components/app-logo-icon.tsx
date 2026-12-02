import { SVGAttributes } from 'react';

// huella de perro (logo de Paseandog)
export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg {...props} viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
            <ellipse cx="6" cy="9" rx="2.2" ry="2.8" />
            <ellipse cx="10" cy="5.5" rx="2.2" ry="2.8" />
            <ellipse cx="14" cy="5.5" rx="2.2" ry="2.8" />
            <ellipse cx="18" cy="9" rx="2.2" ry="2.8" />
            <path d="M12 11c-3 0-6 3.6-6 6.6 0 1.8 1.4 2.9 3 2.9 1.2 0 2-.6 3-.6s1.8.6 3 .6c1.6 0 3-1.1 3-2.9C18 14.6 15 11 12 11z" />
        </svg>
    );
}
