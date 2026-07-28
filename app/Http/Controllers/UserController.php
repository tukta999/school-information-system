<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserPermissionsRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;

class UserController extends Controller
{
    private const GENERAL_USER_ROLE = 'general_user';

    private const ROLE_LABELS = [
        'general_user' => 'ผู้ใช้งานทั่วไป',
        'staff' => 'ครู/บุคลากร',
        'executive' => 'ผู้บริหาร',
        'admin' => 'ผู้ดูแลระบบ',
        'super_admin' => 'ผู้ดูแลระบบสูงสุด',
    ];

    public function index(Request $request): View
    {
        $this->authorize('users.view');

        $search = mb_substr(trim((string) $request->query('q')), 0, 100);

        $users = User::query()
            ->when($search !== '', fn ($q) => $q->where(function ($query) use ($search) {
                $pattern = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $search).'%';
                $query->whereLike('name', $pattern)->orWhereLike('email', $pattern);
            }))
            ->with('roles')
            ->orderBy('name')
            ->orderBy('email')
            ->paginate(20)
            ->withQueryString();

        return view('settings.users.index', [
            'users' => $users,
            'search' => $search,
            'roleLabels' => self::ROLE_LABELS,
        ]);
    }

    public function create(): View
    {
        $this->authorize('users.create');

        $roles = auth()->user()->assignableRoles();

        return view('settings.users.create', [
            'roles' => $roles,
            'roleLabels' => self::ROLE_LABELS,
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'email_verified_at' => now(),
        ]);

        $user->assignRole($data['role']);

        if ($user->hasRole(self::GENERAL_USER_ROLE)) {
            return redirect()
                ->route('settings.users.index')
                ->with('success', 'สร้างบัญชีผู้ใช้ '.$user->name.' เรียบร้อยแล้ว');
        }

        return redirect()
            ->route('settings.users.permissions.edit', $user)
            ->with('success', 'สร้างบัญชีผู้ใช้ '.$user->name.' เรียบร้อยแล้ว');
    }

    public function editPermissions(Request $request, User $user): View
    {
        $this->authorize('users.update');
        $this->assertDirectPermissionsAreManageable($user);

        $rolePermissionNames = $user->getPermissionsViaRoles()->pluck('name')->all();
        $directPermissionNames = $user->getDirectPermissions()->pluck('name')->all();
        $manageablePermissionNames = $this->manageablePermissionNames($request->user());
        $visiblePermissionNames = array_unique([
            ...$rolePermissionNames,
            ...$directPermissionNames,
            ...$manageablePermissionNames,
        ]);
        $permissionGroups = collect($this->permissionGroups())
            ->map(fn (array $permissions) => array_filter(
                $permissions,
                fn (string $name) => in_array($name, $visiblePermissionNames, true),
                ARRAY_FILTER_USE_KEY,
            ))
            ->filter()
            ->all();

        return view('settings.users.permissions', compact(
            'user',
            'permissionGroups',
            'rolePermissionNames',
            'directPermissionNames',
            'manageablePermissionNames',
        ) + [
            'roleLabels' => self::ROLE_LABELS,
        ]);
    }

    public function updatePermissions(User $user, UpdateUserPermissionsRequest $request): RedirectResponse
    {
        $this->assertDirectPermissionsAreManageable($user);

        $manageablePermissionNames = $this->manageablePermissionNames($request->user());
        $submitted = array_intersect(
            $request->validated()['permissions'] ?? [],
            $manageablePermissionNames,
        );
        $protectedDirectPermissions = array_diff(
            $user->getDirectPermissions()->pluck('name')->all(),
            $manageablePermissionNames,
        );

        $user->syncPermissions(array_unique([
            ...$protectedDirectPermissions,
            ...$submitted,
        ]));

        return redirect()
            ->route('settings.users.permissions.edit', $user)
            ->with('success', 'บันทึกสิทธิ์ของ '.$user->name.' เรียบร้อยแล้ว');
    }

    /** @return list<string> */
    private function manageablePermissionNames(User $actor): array
    {
        if ($actor->hasRole('super_admin')) {
            return Permission::orderBy('name')->pluck('name')->all();
        }

        return $actor->getAllPermissions()->pluck('name')->sort()->values()->all();
    }

    private function assertDirectPermissionsAreManageable(User $user): void
    {
        abort_if(
            $user->hasRole('super_admin'),
            403,
            'ไม่สามารถจัดการสิทธิ์ของ Super Admin ได้',
        );

        abort_if(
            $user->hasRole(self::GENERAL_USER_ROLE),
            403,
            'ผู้ใช้งานทั่วไปใช้สิทธิ์อ่านอย่างเดียวที่กำหนดจากระดับสิทธิ์',
        );
    }

    /** @return array<string, array<string, string>> */
    private function permissionGroups(): array
    {
        return [
            'แดชบอร์ด' => [
                'dashboard.view' => 'ดูแดชบอร์ด',
            ],
            'นักเรียน' => [
                'students.view' => 'ดูข้อมูลนักเรียน',
                'students.manage' => 'เพิ่ม/แก้ไข/ลบนักเรียน',
                'students.import' => 'นำเข้าข้อมูลนักเรียน',
                'students.export' => 'ส่งออกข้อมูลนักเรียน',
                'students.promote' => 'เลื่อนชั้นนักเรียน',
            ],
            'รางวัลนักเรียน' => [
                'awards.students.view' => 'ดูรางวัลนักเรียน',
                'awards.students.manage-own' => 'จัดการรางวัลนักเรียนของตนเอง',
                'awards.students.manage-all' => 'จัดการรางวัลนักเรียนทั้งหมด',
            ],
            'รางวัลสถานศึกษา' => [
                'awards.school.view' => 'ดูรางวัลสถานศึกษา',
                'awards.school.manage-own' => 'จัดการรางวัลสถานศึกษาของตนเอง',
                'awards.school.manage-all' => 'จัดการรางวัลสถานศึกษาทั้งหมด',
                'awards.school.approve' => 'อนุมัติรางวัลสถานศึกษา',
            ],
            'บุคลากร' => [
                'personnel.manage' => 'จัดการข้อมูลบุคลากร',
            ],
            'ข้อมูลสถานศึกษา' => [
                'schools.view' => 'ดูข้อมูลสถานศึกษา',
                'schools.manage' => 'จัดการข้อมูลสถานศึกษา',
            ],
            'ปีการศึกษา' => [
                'academic-years.manage' => 'จัดการปีการศึกษา',
                'academic-years.attachments.override' => 'แนบไฟล์ในปีการศึกษาที่ปิดแล้ว',
                'historical-entry-windows.manage' => 'จัดการรอบกรอกข้อมูลย้อนหลัง',
            ],
            'โครงสร้างองค์กร' => [
                'organizational-units.manage' => 'จัดการกลุ่มสาระ/งาน/ฝ่าย',
                'positions.manage' => 'จัดการข้อมูลตำแหน่ง',
                'academic-ranks.manage' => 'จัดการวิทยฐานะ',
            ],
            'การอนุมัติ' => [
                'approvals.view' => 'ดูรายการที่รออนุมัติ',
                'approvals.approve' => 'อนุมัติรายการ',
            ],
            'ชั่วโมงสอน' => [
                'teaching-loads.view-own' => 'ดูชั่วโมงสอนของตนเอง',
                'teaching-loads.manage-own' => 'จัดการชั่วโมงสอนของตนเอง',
                'teaching-loads.view-all' => 'ดูชั่วโมงสอนทั้งหมด',
                'teaching-loads.manage-all' => 'จัดการชั่วโมงสอนทั้งหมด',
                'teaching-loads.approve' => 'อนุมัติชั่วโมงสอน',
            ],
            'งานพิเศษ' => [
                'special-duties.view-own' => 'ดูงานพิเศษของตนเอง',
                'special-duties.view-all' => 'ดูงานพิเศษทั้งหมด',
                'special-duties.manage' => 'จัดการงานพิเศษ',
            ],
            'รายงาน' => [
                'reports.view' => 'ดูรายงาน',
                'reports.export' => 'ส่งออกรายงาน',
            ],
            'ผู้ใช้งาน' => [
                'users.view' => 'ดูรายชื่อผู้ใช้งาน',
                'users.create' => 'เพิ่มผู้ใช้งาน',
                'users.update' => 'แก้ไขผู้ใช้และกำหนดสิทธิ์',
                'users.disable' => 'ระงับการใช้งานผู้ใช้',
                'roles.manage' => 'จัดการ Role',
            ],
            'ระบบ' => [
                'settings.manage' => 'จัดการการตั้งค่าระบบ',
                'audit.view' => 'ดู Audit Log',
            ],
        ];
    }
}
