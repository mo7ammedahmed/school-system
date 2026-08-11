import Form from './Form';
import { Guardian, User } from '@/types';

interface EditProps {
    guardian: Guardian;
    userAccounts: Pick<User, 'id' | 'name' | 'email'>[];
}

export default function Edit({ guardian, userAccounts }: EditProps) {
    return (
        <div>
            <Form guardian={guardian} userAccounts={userAccounts} mode="edit" />

            {guardian.students && guardian.students.length > 0 && (
                <div className="mx-auto mt-6 max-w-3xl sm:px-6 lg:px-8">
                    <div className="overflow-hidden bg-white p-6 shadow-sm sm:rounded-lg">
                        <h3 className="mb-4 text-lg font-semibold text-gray-900">
                            Linked Children ({guardian.students.length})
                        </h3>
                        <ul className="divide-y divide-gray-100">
                            {guardian.students.map((student) => (
                                <li
                                    key={student.id}
                                    className="flex items-center justify-between py-3"
                                >
                                    <span className="text-sm font-medium text-gray-900">
                                        {student.first_name} {student.last_name}
                                    </span>
                                    <span className="text-xs text-gray-500">
                                        {student.student_number}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    </div>
                </div>
            )}
        </div>
    );
}
