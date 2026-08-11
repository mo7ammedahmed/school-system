import Form from './Form';
import { Teacher, User } from '@/types';

interface EditProps {
    teacher: Teacher;
    userAccounts: Pick<User, 'id' | 'name' | 'email'>[];
}

export default function Edit({ teacher, userAccounts }: EditProps) {
    return (
        <Form teacher={teacher} userAccounts={userAccounts} mode="edit" />
    );
}
