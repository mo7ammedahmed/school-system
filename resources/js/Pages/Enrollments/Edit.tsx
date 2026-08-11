import Form from './Form';
import { Enrollment, SchoolClass, Semester, Student } from '@/types';

interface EditProps {
    enrollment: Enrollment;
    students: Pick<Student, 'id' | 'first_name' | 'last_name' | 'student_number'>[];
    classes: SchoolClass[];
    semesters: Semester[];
}

export default function Edit({
    enrollment,
    students,
    classes,
    semesters,
}: EditProps) {
    return (
        <Form
            enrollment={enrollment}
            students={students}
            classes={classes}
            semesters={semesters}
            mode="edit"
        />
    );
}
