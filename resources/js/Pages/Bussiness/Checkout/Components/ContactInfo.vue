<script setup>
import NeoInput from '@/components/Common/NeoInput.vue';
import FormTitles from '@/components/Common/FormTitles.vue';
import { User, UserPen } from 'lucide-vue-next';
import NeoCard from '@/components/Common/NeoCard.vue';
import { useCheckout } from '../Composables/useCheckout';
import { Button } from '@/components/ui/button';


const {
    form,
    user,
    editUserData,
    confirmUserData,
    isEditingUserData,
    isSending,
    isMobile
} = useCheckout();

</script>

<template>
    <NeoCard bg="white" padding="p-6" v-if="!user || isEditingUserData">
        <FormTitles title="Información de contacto" subtitle="Ingresa tus datos de contacto." :icon="User" />

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
            <NeoInput label="Nombre(s)" id="name" v-model="form.shipping.name" placeholder="Nombre(s)" :required="true"
                class="w-full" :error="form.errors['shipping.name']" validation="alpha" />

            <NeoInput label="Apellido(s)" id="lastname" v-model="form.shipping.lastname" placeholder="Apellido(s)"
                :required="true" class="w-full" :error="form.errors['shipping.lastname']" validation="alpha" />

        </div>

        <div class="flex flex-col gap-4 mt-4">

            <NeoInput label="Correo Electrónico" id="email" v-model="form.email" placeholder="juan123@gmail.com"
                :required="true" class="w-full" type="email" :error="form.errors?.email" validation="email" />
            <NeoInput label="Teléfono" id="phone" v-model="form.shipping.phone" placeholder="123-456-7890"
                class="w-full" type="tel" :error="form.errors['shipping.phone']" validation="phone-mx" required />

            <!-- Opción para crear cuenta (Solo Guests) -->
            <div v-if="!user" class="flex items-center gap-2 mt-2">
                <input type="checkbox" id="create_account" v-model="form.create_account"
                    class="w-5 h-5 border-2 border-bull-blue text-bull-pink rounded-none focus:ring-bull-pink">
                <label for="create_account" class="font-bold text-bull-blue text-sm">Guardar mi
                    información y crear cuenta</label>
            </div>
            <NeoInput v-if="form.create_account" v-model="form.password" type="password" label="Crea una contraseña"
                placeholder="Crea una contraseña" class="w-full" :required="true" :error="form.errors?.password"
                validation="password" />

            <NeoInput label="Confirma la Contraseña" v-if="form.create_account" v-model="form.password_confirmation"
                type="password" placeholder="Confirma la contraseña" class="w-full" :required="true"
                :error="form.errors?.password_confirmation" validation="password" />
        </div>

        <div v-if="user && isEditingUserData" class="flex justify-end mt-6">
            <Button variant="neo-neon" shape="pill" :disabled="isSending" @click="confirmUserData">
                Confirmar cambios
            </Button>
        </div>
    </NeoCard>

    <NeoCard bg="white" padding="p-6" v-else>
        <FormTitles title="Información de contacto" subtitle="Tus datos de contacto." :icon="User" />
        <div class="grid grid-cols-2 gap-4 mt-4 mx-auto px-6">
            <div class="flex flex-col">
                <p class="text-sm font-bold text-bull-blue">Nombre:</p>
                <p class="text-sm font-medium text-bull-blue w-auto text-left">{{ form.shipping.name }} {{
                    form.shipping.lastname }}</p>
            </div>
            <div class="flex flex-col">
                <p class="text-sm font-bold text-bull-blue">Correo Electrónico:</p>
                <p class="text-sm font-medium text-bull-blue w-auto text-left truncate">{{ form.email }}</p>
            </div>
            <div class="flex flex-col gap-2">
                <p class="text-sm font-bold text-bull-blue">Teléfono:</p>
                <p class="text-sm font-medium text-bull-blue w-auto text-left">{{ form.shipping.phone ?? "N/A" }}
                </p>
            </div>
            <div v-if="!isMobile" class="flex justify-start gap-4 w-full my-auto">
                <Button variant="neo-blue" shape="pill" @click="editUserData" showable :icon="UserPen"
                    title="Editar información" size="icon">Editar</Button>
            </div>
            <div v-else class="flex justify-center gap-4 w-full my-auto">
                <Button variant="neo-blue" shape="pill" @click="editUserData" :icon="UserPen"
                    title="Editar información" size="sm">Editar</Button>
            </div>
        </div>
    </NeoCard>
</template>