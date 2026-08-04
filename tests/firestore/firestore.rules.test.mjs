import { after, before, describe, test } from 'node:test';
import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import {
    assertFails,
    assertSucceeds,
    initializeTestEnvironment,
} from '@firebase/rules-unit-testing';
import {
    deleteDoc,
    doc,
    getDoc,
    setDoc,
    updateDoc,
} from 'firebase/firestore';

const projectId = 'demo-school-service-monitoring';
const sameBarangayId = 10;
const otherBarangayId = 20;
let testEnvironment;

const approvedClaims = (role, barangayId = sameBarangayId) => ({
    user_id: 100,
    role,
    barangay_id: barangayId,
    is_active: true,
    is_approved: true,
    approval_status: 'approved',
});

const liveBusDocument = (firestore, barangayId = sameBarangayId) => doc(
    firestore,
    'barangays',
    String(barangayId),
    'live_buses',
    '5',
);

const activeTripDocument = (firestore, barangayId = sameBarangayId) => doc(
    firestore,
    'barangays',
    String(barangayId),
    'active_trips',
    '9',
);

const authenticatedFirestore = (uid, claims) => testEnvironment
    .authenticatedContext(uid, claims)
    .firestore();

before(async () => {
    testEnvironment = await initializeTestEnvironment({
        projectId,
        firestore: {
            host: '127.0.0.1',
            port: 8085,
            rules: await readFile(new URL('../../firestore.rules', import.meta.url), 'utf8'),
        },
    });
});

after(async () => {
    await testEnvironment?.cleanup();
});

describe('approved same-barangay live reads', () => {
    for (const role of ['student', 'parent', 'admin']) {
        test(`allows an active approved ${role} to read a same-barangay live bus`, async () => {
            const firestore = authenticatedFirestore(`${role}-100`, approvedClaims(role));

            await assertSucceeds(getDoc(liveBusDocument(firestore)));
        });
    }

    test('allows an active approved client role to read a same-barangay active trip', async () => {
        const firestore = authenticatedFirestore('student-active-trip', approvedClaims('student'));

        await assertSucceeds(getDoc(activeTripDocument(firestore)));
    });
});

describe('denied live reads', () => {
    test('denies an unauthenticated read', async () => {
        const firestore = testEnvironment.unauthenticatedContext().firestore();

        await assertFails(getDoc(liveBusDocument(firestore)));
    });

    test('denies a different-barangay read', async () => {
        const firestore = authenticatedFirestore(
            'student-other-barangay',
            approvedClaims('student', otherBarangayId),
        );

        await assertFails(getDoc(liveBusDocument(firestore, sameBarangayId)));
    });

    test('denies a pending account', async () => {
        const firestore = authenticatedFirestore('parent-pending', {
            ...approvedClaims('parent'),
            is_approved: false,
            approval_status: 'pending',
        });

        await assertFails(getDoc(liveBusDocument(firestore)));
    });

    test('denies a rejected account', async () => {
        const firestore = authenticatedFirestore('student-rejected', {
            ...approvedClaims('student'),
            is_approved: false,
            approval_status: 'rejected',
        });

        await assertFails(getDoc(liveBusDocument(firestore)));
    });

    test('denies an inactive account', async () => {
        const firestore = authenticatedFirestore('student-inactive', {
            ...approvedClaims('student'),
            is_active: false,
        });

        await assertFails(getDoc(liveBusDocument(firestore)));
    });

    for (const role of ['driver', 'super_admin']) {
        test(`denies direct live reads for the ${role} role`, async () => {
            const firestore = authenticatedFirestore(`${role}-100`, approvedClaims(role));

            await assertFails(getDoc(liveBusDocument(firestore)));
        });
    }

    test('denies a token missing required authorization claims', async () => {
        const firestore = authenticatedFirestore('missing-claims', {
            role: 'student',
            barangay_id: sameBarangayId,
        });

        await assertFails(getDoc(liveBusDocument(firestore)));
    });

    test('denies an unknown collection', async () => {
        const firestore = authenticatedFirestore('student-unknown', approvedClaims('student'));

        await assertFails(getDoc(doc(firestore, 'users', '100')));
    });
});

describe('all client writes remain denied', () => {
    test('denies create, update, and delete for an approved same-barangay user', async () => {
        const firestore = authenticatedFirestore('student-writer', approvedClaims('student'));
        const reference = liveBusDocument(firestore);

        await assertFails(setDoc(reference, { latitude: 15.2 }));
        await assertFails(updateDoc(reference, { latitude: 15.3 }));
        await assertFails(deleteDoc(reference));
    });

    test('denies writes to active trips and unknown collections', async () => {
        const firestore = authenticatedFirestore('admin-writer', approvedClaims('admin'));

        await assertFails(setDoc(activeTripDocument(firestore), { trip_status: 'active' }));
        await assertFails(setDoc(doc(firestore, 'anything', '1'), { unsafe: true }));
    });
});

test('the suite uses the isolated demo project only', () => {
    assert.match(projectId, /^demo-/);
});
