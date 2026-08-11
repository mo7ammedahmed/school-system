import Form from './Form';
import { User } from '@/types';

interface CreateProps {
    userAccounts: Pick<User, 'id' | 'name' | 'email'>[];
}

export default function Create({ userAccounts }: CreateProps) {
    return <Form userAccounts={userAccounts} mode="create" />;
}
