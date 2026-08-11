import Form from './Form';
import { Guardian, User } from '@/types';

interface CreateProps {
    guardians: Guardian[];
    userAccounts: Pick<User, 'id' | 'name' | 'email'>[];
}

export default function Create({ guardians, userAccounts }: CreateProps) {
    return <Form guardians={guardians} userAccounts={userAccounts} mode="create" />;
}
