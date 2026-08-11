import Form from './Form';
import { FeePlan, Semester, Student } from '@/types';

interface CreateProps {
    students: Student[];
    feePlans: FeePlan[];
    semesters: Semester[];
}

export default function Create(props: CreateProps) {
    return <Form {...props} mode="create" />;
}
