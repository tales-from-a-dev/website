<?php

declare(strict_types=1);

namespace App\Experience\Ui\Form\Type;

use App\Experience\Domain\Enum\ExperiencePositionEnum;
use App\Experience\Domain\Enum\ExperienceTypeEnum;
use App\Experience\Ui\Form\Data\ExperienceDto;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Extension\Core\Type\BoundsType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\UrlType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

use function Symfony\Component\String\s;

/**
 * @extends AbstractType<ExperienceDto>
 */
class ExperienceType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('company', TextType::class, [
                'label' => 'label.company',
            ])
            ->add('website', UrlType::class, [
                'label' => 'label.website',
                'required' => false,
            ])
            ->add('type', EnumType::class, [
                'class' => ExperienceTypeEnum::class,
                'label' => 'label.experience_type',
            ])
            ->add('position', EnumType::class, [
                'class' => ExperiencePositionEnum::class,
                'label' => 'label.experience_position',
            ])
            ->add('technologies', TextType::class, [
                'label' => 'label.technologies',
                'required' => false,
            ])
            ->add('description', TextareaType::class, [
                'label' => 'label.description',
                'required' => false,
                'attr' => [
                    'rows' => 8,
                ],
                'empty_data' => '',
            ])
            ->add('period', BoundsType::class, [
                'label' => 'label.experience_period',
                'type' => DateType::class,
                'inherit_data' => true,
                'options' => [
                    'format' => 'yyyy-MM-dd',
                    'input' => 'datetime_immutable',
                ],
                'from_options' => [
                    'label' => 'label.start_at',
                    'property_path' => 'startAt',
                ],
                'to_options' => [
                    'label' => 'label.end_at',
                    'property_path' => 'endAt',
                    'required' => false,
                ],
            ])
        ;

        $builder->get('technologies')
            ->addModelTransformer(new CallbackTransformer(
                static function (?array $tagsAsArray): string {
                    // transform the array to a string
                    return s(', ')->join($tagsAsArray ?? [])->trim()->toString();
                },
                static function (?string $tagsAsString): array {
                    // transform the string back to an array
                    return null === $tagsAsString ? [] : s($tagsAsString)->trim()->split(', ');
                }
            ))
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ExperienceDto::class,
            'empty_data' => new ExperienceDto(),
            'translation_domain' => 'forms',
        ]);
    }
}
