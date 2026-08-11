import Form from './Form';
import { SchoolClass, Semester, Student } from '@/types';

interface CreateProps {
    students: Pick<Student, 'id' | 'first_name' | 'last_name' | 'student_number'>[];
    classes: SchoolClass[];
    semesters: Semester[];
}

export default function Create({ students, classes, semesters }: CreateProps) {
    return (
        <Form students={students} classes={classes} semesters={semesters} mode="create" />
    );
}
