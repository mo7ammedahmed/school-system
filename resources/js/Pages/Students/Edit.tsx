import Form from './Form';
import { Guardian, Student, User } from '@/types';

interface EditProps {
    student: Student;
    guardians: Guardian[];
    userAccounts: Pick<User, 'id' | 'name' | 'email'>[];
}

export default function Edit({ student, guardians, userAccounts }: EditProps) {
    return (
        <Form
            student={student}
            guardians={guardians}
            userAccounts={userAccounts}
            mode="edit"
        />
    );
}
